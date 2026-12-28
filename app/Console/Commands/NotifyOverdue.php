<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyOverdue extends Command
{
    protected $signature = 'helpdesk:notify-overdue';

    protected $description = 'Email the assigned agent (or admins) once for every ticket that has become overdue';

    public function handle(NotificationService $notifications): int
    {
        $tickets = Ticket::with(['client', 'assignee'])
            ->where('status', 'open')
            ->where('due_at', '<', now())
            ->whereNull('overdue_notified_at')
            ->get();

        foreach ($tickets as $ticket) {
            $notifications->overdue($ticket);
            // Plain query so the ticket's "updated" time does not change.
            DB::table('tickets')->where('id', $ticket->id)->update(['overdue_notified_at' => now()]);
        }

        $this->info("Overdue emails sent for {$tickets->count()} ticket(s).");

        return self::SUCCESS;
    }
}
