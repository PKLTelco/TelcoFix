<?php

namespace App\Http\Controllers;

use App\Models\CannedResponse;
use App\Models\Department;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

// Staff side: queues, ticket page, replies, assignment, transfers, export.
class TicketController extends Controller
{
    public function __construct(private TicketService $service, private NotificationService $notifications)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        [$queue, $deptId, $term, $priority, $organizationId] = $this->filters($request);

        $counts = [];
        foreach (Ticket::QUEUES as $key => $label) {
            $counts[$key] = Ticket::visibleTo($user)->queue($key, $user)->count();
        }

        $tickets = $this->filteredQuery($user, $queue, $deptId, $term, $priority, $organizationId)
            ->with(['client.organization', 'department', 'assignee'])
            ->latest('updated_at')
            ->limit(200)
            ->get();

        // Sidebar: each department with the number of tickets it has in the current queue.
        $departments = Department::withCount(['tickets' => fn ($q) => $q->visibleTo($user)->queue($queue, $user)])
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->departments()->pluck('departments.id')->all()))
            ->orderBy('name')->get();

        return view('tickets.index', [
            'tickets' => $tickets, 'queue' => $queue, 'term' => $term, 'counts' => $counts, 'departments' => $departments,
            'deptId' => $deptId, 'priority' => $priority, 'organizationId' => $organizationId,
            'organizations' => Organization::orderBy('name')->get(),
        ]);
    }

    // Downloads the list you are looking at (same queue, department, priority and search) as a CSV file.
    public function export(Request $request)
    {
        $user = $request->user();
        [$queue, $deptId, $term, $priority, $organizationId] = $this->filters($request);
        // Tickets ticked on the list (empty = the whole list). Only tickets the person may see are ever exported.
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        $tickets = $this->filteredQuery($user, $queue, $deptId, $term, $priority, $organizationId)
            ->when($ids !== [], fn ($q) => $q->whereIn('tickets.id', $ids))
            ->with(['client.organization', 'department', 'topic', 'assignee'])
            ->latest('updated_at')->limit(5000)->get();

        $stamp = fn ($date) => $date?->format('Y-m-d H:i') ?? '';

        return response()->streamDownload(function () use ($tickets, $stamp) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read accents and other characters correctly
            $put = fn (array $row) => fputcsv($out, array_map([self::class, 'csvSafe'], $row), ',', '"', '');

            $put(['Ticket', 'Subject', 'Client ID', 'Client', 'Email', 'Organization', 'Department', 'Help topic', 'Status', 'Priority', 'Assigned to', 'Created', 'Due', 'First response', 'Closed', 'Rating']);
            foreach ($tickets as $t) {
                $put([$t->id, $t->subject, $t->client->client_number, $t->client->name, $t->client->email, $t->client->organization?->name ?? '', $t->department->name, $t->topic->name,
                    ucfirst($t->displayStatus()), ucfirst($t->priority), $t->assignee?->name ?? 'Unassigned',
                    $stamp($t->created_at), $stamp($t->due_at), $stamp($t->first_response_at), $stamp($t->closed_at), $t->rating ?? '']);
            }
            fclose($out);
        }, 'tickets-'.$queue.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['client.organization', 'department', 'topic', 'assignee', 'slaPlan', 'values', 'attachments', 'events.user', 'mergedInto', 'mergedTickets']);

        $index = $ticket->entries()->get(['id', 'type', 'author', 'body'])->values()->map(fn ($e, $i) => [
            'id' => $e->id,
            'author' => $e->author,
            'preview' => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $e->body)), 70),
            'page' => intdiv($i, 10) + 1,
        ]);
        $entries = $ticket->entries()->with('attachments')->paginate(10)->withQueryString();

        return view('tickets.show', [
            'entries' => $entries, 'index' => $index,
            'ticket' => $ticket,
            'assignable' => $this->assignable($ticket),
            'departments' => Department::orderBy('name')->get(),
            'canned' => CannedResponse::orderBy('title')->get(),
        ]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        if ($ticket->merged_into_id) {
            return back()->withErrors(['body' => "This ticket was merged into #{$ticket->merged_into_id}. Reply there."]);
        }
        $data = $request->validate([
            'type' => ['required', 'in:reply,note'],
            'body' => ['required', 'string', 'max:10000'],
            'attachment' => array_merge(['nullable'], TicketService::fileRules()),
        ]);

        $entry = $ticket->entries()->create(['type' => $data['type'], 'author' => $request->user()->name, 'body' => $data['body']]);
        if ($request->hasFile('attachment')) {
            $this->service->storeFile($ticket, $request->file('attachment'), $entry);
        }

        if ($data['type'] === 'reply') {
            $ticket->first_response_at ??= now(); // the first reply to the client is the "first response"
            if ($ticket->status === 'open') {
                $ticket->applyStatus('answered');
            }
            $ticket->save();
            $this->notifications->staffReplied($ticket, $entry); // email the client
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', $data['type'] === 'note' ? 'Note posted.' : 'Reply sent to the client.');
    }

    // Decline a request. The reason goes to the client (in the thread and by email). Only staff can reopen it.
    public function decline(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        $ticket->entries()->create(['type' => 'reply', 'author' => $request->user()->name, 'body' => "This request was declined.\n\nReason: {$data['reason']}"]);
        $ticket->first_response_at ??= now();
        $ticket->applyStatus('declined');
        $ticket->save();
        $ticket->logEvent('status', 'Declined: '.$data['reason'], $request->user());
        $this->notifications->declined($ticket, $data['reason']);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Request declined. The client has been told the reason.');
    }

    // Merge this ticket into another one of the same client.
    public function merge(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $user = $request->user();
        $data = $request->validate(['target_id' => ['required', 'integer']]);

        // Only tickets the person may see can be a target (and a hidden one looks the same as a missing one).
        $target = Ticket::visibleTo($user)->find($data['target_id']);

        $problem = match (true) {
            ! $target => 'There is no ticket with that number.',
            $target->id === $ticket->id => 'A ticket cannot be merged into itself.',
            $ticket->merged_into_id !== null => "This ticket was already merged into #{$ticket->merged_into_id}.",
            $target->merged_into_id !== null => "Ticket #{$target->id} was itself merged into #{$target->merged_into_id}. Merge into that one instead.",
            $target->client_id !== $ticket->client_id => 'Both tickets must belong to the same client.',
            default => null,
        };
        if ($problem) {
            return back()->withErrors(['target_id' => $problem]);
        }

        $this->service->merge($ticket, $target, $user);
        $this->notifications->merged($ticket->fresh(), $target->fresh(), $user);

        return redirect()->route('tickets.show', $target)->with('success', "Ticket #{$ticket->id} was merged into this ticket.");
    }

    // Change status, assignee, priority, or transfer to another department.
    public function update(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $user = $request->user();
        $data = $request->validate([
            'status' => ['nullable', 'in:open,answered,closed'],
            'assignee_id' => ['nullable', 'integer'],
            'priority' => ['nullable', 'in:'.implode(',', array_keys(Ticket::PRIORITIES))],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $previousAssignee = $ticket->assignee_id;
        $message = 'Ticket updated.';

        if (! empty($data['department_id']) && $data['department_id'] != $ticket->department_id) {
            // Transfer: the new department's least busy agent takes the ticket.
            $from = $ticket->department;
            $transferredFrom = $from;
            $previousAssigneeUser = $ticket->assignee;
            $to = Department::findOrFail($data['department_id']);
            $agent = $this->service->pickAgent($to, $ticket->client);

            $ticket->department_id = $to->id;
            $ticket->assignee_id = $agent?->id;
            $ticket->logEvent('transferred', "Transferred from {$from->name} to {$to->name}", $user);
            $ticket->logEvent('assigned', $agent ? "Assigned automatically to {$agent->name}" : 'No agent works in this department, so the ticket is unassigned', null);
            $message = "Ticket transferred to {$to->name}.";
        } elseif ($request->has('assignee_id')) {
            $id = $data['assignee_id'] ?? null;
            if ($id && ! $this->assignable($ticket)->contains('id', $id)) {
                return back()->withErrors(['assignee_id' => 'That person does not work in this ticket\'s department.']);
            }
            if (($id ?: null) != $ticket->assignee_id) {
                $ticket->assignee_id = $id ?: null;
                $ticket->logEvent('assigned', $id ? 'Assigned to '.User::find($id)->name : 'Unassigned', $user);
            }
        }

        if (! empty($data['priority']) && $data['priority'] !== $ticket->priority) {
            $ticket->priority = $data['priority'];
            $ticket->logEvent('priority', 'Priority changed to '.Ticket::PRIORITIES[$data['priority']], $user);
        }

        if (! empty($data['status']) && $data['status'] !== $ticket->status) {
            if ($data['status'] === 'open') {
                $ticket->resetDue(); // reopened: restart the SLA clock
            }
            $wasClosed = in_array($ticket->status, ['closed', 'declined'], true);
            $ticket->applyStatus($data['status']);
            $ticket->logEvent('status', match ($data['status']) {
                'closed' => 'Ticket closed',
                'open' => $wasClosed ? 'Ticket reopened' : 'Marked as open',
                default => 'Marked as answered',
            }, $user);
        }
        $ticket->save();

        // A transfer: tell the client and the agent who had the ticket.
        if (isset($transferredFrom)) {
            $this->notifications->transferred($ticket->fresh(), $transferredFrom, $user, $previousAssigneeUser);
        }

        // Tell the new assignee (not when someone assigns the ticket to themselves).
        if ($ticket->assignee_id && $ticket->assignee_id != $previousAssignee && $ticket->assignee_id != $user->id) {
            $this->notifications->assigned($ticket->fresh(), $user);
        }

        // After a transfer an agent may no longer be allowed to see the ticket.
        if (! Ticket::visibleTo($user)->whereKey($ticket->id)->exists()) {
            return redirect()->route('tickets.index')->with('success', $message);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', $message);
    }

    /* ---------------- helpers ---------------- */

    // Reads the queue, department, search and priority from the address.
    private function filters(Request $request): array
    {
        $queue = $request->query('queue', 'open');
        abort_unless(array_key_exists($queue, Ticket::QUEUES), 404);

        $priority = (string) $request->query('priority', '');

        return [
            $queue,
            (int) $request->query('department', 0),
            trim((string) $request->query('q', '')),
            array_key_exists($priority, Ticket::PRIORITIES) ? $priority : null,
            (int) $request->query('organization', 0),
        ];
    }

    private function filteredQuery(User $user, string $queue, int $deptId, string $term, ?string $priority, int $organizationId = 0): Builder
    {
        return Ticket::query()
            ->visibleTo($user)
            ->queue($queue, $user)
            ->when($deptId > 0, fn ($query) => $query->where('department_id', $deptId))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($organizationId > 0, fn ($query) => $query->whereHas('client', fn ($c) => $c->where('organization_id', $organizationId)))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($w) => $w
                    ->where('id', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)->orWhere('client_number', 'like', $like)
                        ->orWhereHas('organization', fn ($o) => $o->where('name', 'like', $like))));
            });
    }

    // A spreadsheet would run text that starts with = + - or @ as a formula, so those get a leading apostrophe.
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless(Ticket::visibleTo($request->user())->whereKey($ticket->id)->exists(), 403);
    }

    // Admins plus the agents of the ticket's department (and whoever has it now).
    private function assignable(Ticket $ticket)
    {
        return User::where(fn ($q) => $q
            ->where('role', 'admin')
            ->orWhere('id', $ticket->assignee_id)
            ->orWhere(fn ($w) => $w->where('role', 'agent')
                ->whereHas('departments', fn ($d) => $d->where('departments.id', $ticket->department_id))))
            ->orderBy('name')->get();
    }
}
