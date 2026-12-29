<?php

namespace App\Http\Controllers;

use App\Models\FormField;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Http\Request;

// Everything a signed-in client can do with their own tickets.
class ClientTicketController extends Controller
{
    public function __construct(private TicketService $service, private NotificationService $notifications)
    {
    }

    // "My tickets" table.
    public function index(Request $request)
    {
        $all = $request->user()->tickets()->with(['department', 'topic'])->latest('updated_at')->get();
        $status = $request->query('status');
        $tickets = in_array($status, ['open', 'answered', 'closed', 'declined'], true) ? $all->where('status', $status) : $all;

        return view('client.index', ['tickets' => $tickets, 'all' => $all, 'status' => $status]);
    }

    public function create()
    {
        // "We aim to reply by ...": the due time a new ticket would get for each help topic (the SLA plan, in business hours if set).
        $topics = Topic::with(['department.slaPlan', 'slaPlan'])->orderBy('name')->get();
        $default = SlaPlan::where('is_default', true)->first();
        $dueByTopic = $topics->mapWithKeys(function (Topic $topic) use ($default) {
            $plan = $topic->slaPlan ?? $topic->department->slaPlan ?? $default;
            $due = $plan ? $plan->dueFrom(now()) : now()->addHours(config('helpdesk.sla_hours'));

            return [$topic->id => $due->format('D, M j, H:i')];
        });

        return view('client.create', [
            'dueByTopic' => $dueByTopic,
            'topics' => $topics,
            'fields' => FormField::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $topic = Topic::find((int) $request->input('topic_id'));
        if (! $topic) {
            return back()->withInput()->withErrors(['topic_id' => 'Choose a help topic.']);
        }

        // The form is built from the admin's custom fields for this help topic.
        $fields = FormField::forTopic($topic)->get();
        $rules = [];
        if ($topic->show_subject) {
            $rules['subject'] = ['required', 'string', 'max:200'];
        }
        if ($topic->show_message) {
            $rules['message'] = ['required', 'string', 'max:10000'];
        }
        $names = [];
        foreach ($fields as $field) {
            $key = ($field->type === 'file' ? 'files.' : 'fields.').$field->id;
            $rules[$key] = $field->rules();
            $names[$key] = $field->label;
        }
        $request->validate($rules, [], $names);

        // Hidden questions: the subject is the topic name, and the message is built from the answers.
        $answers = $request->input('fields', []);
        $subject = $topic->show_subject ? trim((string) $request->input('subject')) : $topic->name;
        $message = $topic->show_message ? trim((string) $request->input('message')) : $this->summary($fields, $answers);

        $ticket = $this->service->create(
            $request->user(), $topic,
            $subject, $message,
            $fields, $request->input('fields', []), $request->file('files', [])
        );

        return redirect()->route('my.tickets.show', $ticket)->with('success', "Ticket #{$ticket->id} created.");
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->client_id == $request->user()->id, 404);

        // Clients never see internal notes.
        $ticket->load([
            'department', 'topic', 'assignee', 'values', 'attachments', 'mergedInto',
            'entries' => fn ($q) => $q->where('type', '!=', 'note'),
            'entries.attachments',
        ]);

        $visible = $ticket->entries()->where('type', '!=', 'note');
        $index = (clone $visible)->get(['id', 'type', 'author', 'body'])->values()->map(fn ($e, $i) => [
            'id' => $e->id,
            'author' => $e->author,
            'preview' => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $e->body)), 70),
            'page' => intdiv($i, 10) + 1,
        ]);
        $entries = (clone $visible)->with('attachments')->paginate(10)->withQueryString();

        return view('client.show', ['ticket' => $ticket, 'entries' => $entries, 'index' => $index]);
    }

    // The client rates how the ticket was handled (1 to 5) once it is closed.
    public function rate(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->client_id == $request->user()->id, 404);
        abort_unless($ticket->status === 'closed', 422, 'Only closed tickets can be rated.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'rating_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticket->forceFill(['rating' => $data['rating'], 'rating_comment' => $data['rating_comment'] ?? null, 'rated_at' => now()])->save();
        $ticket->logEvent('rated', "Client rated this ticket {$data['rating']} out of 5", $request->user());

        return redirect()->route('my.tickets.show', $ticket)->with('success', 'Thank you for your feedback.');
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->client_id == $request->user()->id, 404);
        if ($ticket->merged_into_id) {
            return back()->withErrors(['body' => "This ticket was merged into #{$ticket->merged_into_id}. Please reply there."]);
        }
        if ($ticket->status === 'declined') {
            return back()->withErrors(['body' => 'This request was declined. Only our staff can reopen it.']);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'attachment' => array_merge(['nullable'], TicketService::fileRules()),
        ]);

        $entry = $ticket->entries()->create(['type' => 'message', 'author' => $request->user()->name, 'body' => $data['body']]);
        if ($request->hasFile('attachment')) {
            $this->service->storeFile($ticket, $request->file('attachment'), $entry);
        }

        // A client reply puts the ticket back in the staff queue and restarts the SLA clock.
        if ($ticket->status !== 'open') {
            $wasClosed = $ticket->status === 'closed';
            $ticket->applyStatus('open');
            $ticket->resetDue();
            $ticket->save();
            $ticket->logEvent('status', $wasClosed ? 'Ticket reopened by the client' : 'Client replied, back in the queue', $request->user());
        }

        $this->notifications->clientReplied($ticket, $entry); // email the agent

        return redirect()->route('my.tickets.show', $ticket)->with('success', 'Reply sent.');
    }

    private function summary($fields, array $answers): string
    {
        $lines = [];
        foreach ($fields as $field) {
            if ($field->type === 'file') {
                continue;
            }
            $value = trim((string) ($answers[$field->id] ?? ''));
            if ($value !== '') {
                $lines[] = $field->label.': '.$value;
            }
        }

        return $lines ? implode("\n", $lines) : 'No details were given.';
    }
}
