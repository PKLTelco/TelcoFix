<?php

namespace App\Services;

use App\Mail\TicketNotification;
use App\Models\Department;
use App\Models\Entry;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Every email the system sends. Turn them all off with HELPDESK_EMAIL=false in .env.
class NotificationService
{
    // New ticket: confirmation to the client, alert to the assigned agent (or the admins if nobody is assigned).
    public function ticketCreated(Ticket $ticket): void
    {
        $ticket->loadMissing(['client', 'assignee', 'department']);
        $due = $ticket->due_at?->format('M j, Y H:i');
        $first = $ticket->entries()->orderBy('id')->value('body');

        $this->send([$ticket->client],
            "[#{$ticket->id}] We received your ticket: {$ticket->subject}",
            'We received your ticket',
            array_filter(["Hello {$ticket->client->name},", "Ticket #{$ticket->id} was created and sent to the {$ticket->department->name} department.", $due ? "We aim to respond by {$due}." : null]),
            null, route('my.tickets.show', $ticket), 'View my ticket');

        $this->send($this->staffFor($ticket),
            "[#{$ticket->id}] New ticket: {$ticket->subject}",
            $ticket->assignee ? 'A new ticket is assigned to you' : 'A new ticket has no agent',
            array_filter(["{$ticket->client->name} ({$ticket->client->client_number}) opened a ticket.", "Department: {$ticket->department->name}", $due ? "Due: {$due}" : null]),
            $first ? Str::limit($first, 1000) : null, route('tickets.show', $ticket));
    }

    // Staff replied: tell the client (internal notes are never emailed).
    public function staffReplied(Ticket $ticket, Entry $entry): void
    {
        $ticket->loadMissing('client');

        $this->send([$ticket->client],
            "[#{$ticket->id}] Re: {$ticket->subject}",
            'There is a new reply to your ticket',
            ["{$entry->author} replied to ticket #{$ticket->id}."],
            Str::limit($entry->body, 1000), route('my.tickets.show', $ticket), 'View and reply');
    }

    // Client replied: tell the assigned agent (or the admins).
    public function clientReplied(Ticket $ticket, Entry $entry): void
    {
        $ticket->loadMissing(['client', 'assignee']);

        $this->send($this->staffFor($ticket),
            "[#{$ticket->id}] Client reply: {$ticket->subject}",
            "{$ticket->client->name} replied",
            ["{$ticket->client->name} ({$ticket->client->client_number}) replied to ticket #{$ticket->id}."],
            Str::limit($entry->body, 1000), route('tickets.show', $ticket));
    }

    // A staff member assigned the ticket to somebody else.
    public function assigned(Ticket $ticket, User $by): void
    {
        $ticket->loadMissing(['client', 'assignee']);
        if (! $ticket->assignee) {
            return;
        }

        $this->send([$ticket->assignee],
            "[#{$ticket->id}] Assigned to you: {$ticket->subject}",
            'A ticket was assigned to you',
            ["{$by->name} assigned ticket #{$ticket->id} to you.", "Client: {$ticket->client->name} ({$ticket->client->client_number})"],
            null, route('tickets.show', $ticket));
    }

    // Sent once by the scheduled command when a ticket passes its due time.
    public function overdue(Ticket $ticket): void
    {
        $ticket->loadMissing(['client', 'assignee']);
        $due = $ticket->due_at?->format('M j, Y H:i');

        $this->send($this->staffFor($ticket),
            "[#{$ticket->id}] OVERDUE: {$ticket->subject}",
            'A ticket is overdue',
            ["Ticket #{$ticket->id} from {$ticket->client->name} was due {$due} and is still waiting for a reply."],
            null, route('tickets.show', $ticket));
    }

    // A ticket was moved to another department: tell the client, and the agent who had it.
    public function transferred(Ticket $ticket, Department $from, User $by, ?User $previousAssignee): void
    {
        $ticket->loadMissing(['client', 'department']);

        $this->send([$ticket->client],
            "[#{$ticket->id}] Moved to {$ticket->department->name}: {$ticket->subject}",
            'Your ticket was moved',
            ["Ticket #{$ticket->id} is now handled by the {$ticket->department->name} department (it was with {$from->name}).", 'You do not need to do anything.'],
            null, route('my.tickets.show', $ticket), 'View my ticket');

        // The new assignee already gets the "assigned to you" email. The previous one is told it left their hands.
        if ($previousAssignee && $previousAssignee->id != $by->id && $previousAssignee->id != $ticket->assignee_id) {
            $this->send([$previousAssignee],
                "[#{$ticket->id}] Transferred away: {$ticket->subject}",
                'A ticket you were handling was transferred',
                ["{$by->name} transferred ticket #{$ticket->id} from {$from->name} to {$ticket->department->name}."],
                null, route('tickets.index'), 'Open the ticket list');
        }
    }

    // Two tickets from the same client were combined: tell the client, and the agent of the ticket that stays open.
    public function merged(Ticket $source, Ticket $target, User $by): void
    {
        $source->loadMissing('client');
        $target->loadMissing('assignee');

        $this->send([$source->client],
            "[#{$source->id}] Merged into #{$target->id}: {$source->subject}",
            'Your two tickets were combined',
            ["Ticket #{$source->id} (\"{$source->subject}\") was merged into ticket #{$target->id} because they were about the same thing.", "Please continue the conversation in ticket #{$target->id}."],
            null, route('my.tickets.show', $target), "Open ticket #{$target->id}");

        if ($target->assignee && $target->assignee->id != $by->id) {
            $this->send([$target->assignee],
                "[#{$target->id}] Ticket #{$source->id} was merged into yours",
                'A ticket was merged into one of yours',
                ["{$by->name} merged ticket #{$source->id} (\"{$source->subject}\") into ticket #{$target->id}. Its messages are now in this ticket."],
                null, route('tickets.show', $target));
        }
    }

    // The team declined the request. The reason is included, and the client cannot reopen the ticket.
    public function declined(Ticket $ticket, string $reason): void
    {
        $ticket->loadMissing('client');

        $this->send([$ticket->client],
            "[#{$ticket->id}] Declined: {$ticket->subject}",
            'Your request was declined',
            ["Ticket #{$ticket->id} was declined by our team.", "Reason: {$reason}", 'Only our staff can reopen this ticket.'],
            null, route('my.tickets.show', $ticket), 'View my ticket');
    }

    // The ticket was closed automatically because the client did not reply.
    public function autoClosed(Ticket $ticket, int $days): void
    {
        $ticket->loadMissing('client');

        $this->send([$ticket->client],
            "[#{$ticket->id}] Closed: {$ticket->subject}",
            'Your ticket was closed',
            ["Ticket #{$ticket->id} was closed because we did not hear back for {$days} days.", 'If you still need help, just reply and it will be reopened.'],
            null, route('my.tickets.show', $ticket), 'View my ticket');
    }

    // The assigned agent, or all admins when nobody is assigned.
    private function staffFor(Ticket $ticket)
    {
        return $ticket->assignee ? collect([$ticket->assignee]) : User::where('role', 'admin')->get();
    }

    private function send($recipients, string $subject, string $heading, array $lines, ?string $quote, string $url, string $button = 'Open ticket'): void
    {
        if (! config('helpdesk.email_notifications')) {
            return;
        }

        foreach (collect($recipients)->filter()->unique('id') as $user) {
            try {
                Mail::to($user->email)->send(new TicketNotification($subject, $heading, array_values($lines), $quote, $url, $button));
            } catch (\Throwable $e) {
                report($e); // a mail problem must never break the ticket action that triggered it
            }
        }
    }
}
