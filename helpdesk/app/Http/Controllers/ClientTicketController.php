<?php

namespace App\Http\Controllers;

use App\Models\FormField;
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
        $tickets = in_array($status, ['open', 'answered', 'closed'], true) ? $all->where('status', $status) : $all;

        return view('client.index', ['tickets' => $tickets, 'all' => $all, 'status' => $status]);
    }

    public function create()
    {
        return view('client.create', [
            'topics' => Topic::orderBy('name')->get(),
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
        $rules = [
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
        ];
        $names = [];
        foreach ($fields as $field) {
            $key = ($field->type === 'file' ? 'files.' : 'fields.').$field->id;
            $rules[$key] = $field->rules();
            $names[$key] = $field->label;
        }
        $request->validate($rules, [], $names);

        $ticket = $this->service->create(
            $request->user(), $topic,
            $request->input('subject'), $request->input('message'),
            $fields, $request->input('fields', []), $request->file('files', [])
        );

        return redirect()->route('my.tickets.show', $ticket)->with('success', "Ticket #{$ticket->id} created.");
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->client_id == $request->user()->id, 404);

        // Clients never see internal notes.
        $ticket->load([
            'department', 'topic', 'assignee', 'values', 'attachments',
            'entries' => fn ($q) => $q->where('type', '!=', 'note'),
            'entries.attachments',
        ]);

        return view('client.show', ['ticket' => $ticket]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->client_id == $request->user()->id, 404);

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
            $ticket->status = 'open';
            $ticket->resetDue();
            $ticket->save();
        }

        $this->notifications->clientReplied($ticket, $entry); // email the agent

        return redirect()->route('my.tickets.show', $ticket)->with('success', 'Reply sent.');
    }
}
