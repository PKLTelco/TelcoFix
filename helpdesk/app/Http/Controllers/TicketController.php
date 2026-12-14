<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;

// Staff side: queues, ticket page, replies, assignment.
class TicketController extends Controller
{
    public function __construct(private TicketService $service)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $queue = $request->query('queue', 'open');
        abort_unless(array_key_exists($queue, Ticket::QUEUES), 404);

        $counts = [];
        foreach (Ticket::QUEUES as $key => $label) {
            $counts[$key] = Ticket::visibleTo($user)->queue($key, $user)->count();
        }

        $term = trim((string) $request->query('q', ''));
        $tickets = Ticket::with(['client', 'department', 'assignee'])
            ->visibleTo($user)
            ->queue($queue, $user)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($w) => $w
                    ->where('id', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)->orWhere('client_number', 'like', $like)));
            })
            ->latest('updated_at')
            ->limit(200)
            ->get();

        $departments = Department::withCount(['tickets' => fn ($q) => $q->visibleTo($user)])
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->departments()->pluck('departments.id')->all()))
            ->orderBy('name')->get();

        return view('tickets.index', compact('tickets', 'queue', 'term', 'counts', 'departments'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['client', 'department', 'topic', 'assignee', 'slaPlan', 'values', 'attachments', 'entries.attachments']);

        return view('tickets.show', ['ticket' => $ticket, 'assignable' => $this->assignable($ticket)]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate([
            'type' => ['required', 'in:reply,note'],
            'body' => ['required', 'string', 'max:10000'],
            'attachment' => array_merge(['nullable'], TicketService::fileRules()),
        ]);

        $entry = $ticket->entries()->create(['type' => $data['type'], 'author' => $request->user()->name, 'body' => $data['body']]);
        if ($request->hasFile('attachment')) {
            $this->service->storeFile($ticket, $request->file('attachment'), $entry);
        }
        if ($data['type'] === 'reply' && $ticket->status === 'open') {
            $ticket->update(['status' => 'answered']);
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', $data['type'] === 'note' ? 'Note posted.' : 'Reply sent to the client.');
    }

    // Change status and/or assignee.
    public function update(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate([
            'status' => ['nullable', 'in:open,answered,closed'],
            'assignee_id' => ['nullable', 'integer'],
        ]);

        if ($request->has('assignee_id')) {
            $id = $data['assignee_id'] ?? null;
            if ($id && ! $this->assignable($ticket)->contains('id', $id)) {
                return back()->withErrors(['assignee_id' => 'That person does not work in this ticket\'s department.']);
            }
            $ticket->assignee_id = $id ?: null;
        }
        if ($request->has('status') && ! empty($data['status'])) {
            if ($data['status'] === 'open' && $ticket->status !== 'open') {
                $ticket->resetDue(); // reopened: restart the SLA clock
            }
            $ticket->status = $data['status'];
        }
        $ticket->save();

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket updated.');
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
