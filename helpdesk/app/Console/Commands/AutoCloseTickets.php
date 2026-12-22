<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class AutoCloseTickets extends Command
{
    protected $signature = 'helpdesk:auto-close';

    protected $description = 'Close answered tickets that the client has not replied to for a number of days';

    public function handle(NotificationService $notifications): int
    {
        $days = (int) config('helpdesk.auto_close_days');
        if ($days <= 0) {
            $this->info('Auto-close is turned off (HELPDESK_AUTO_CLOSE_DAYS=0).');

            return self::SUCCESS;
        }

        $tickets = Ticket::with('client')
            ->where('status', 'answered')
            ->where('updated_at', '<', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->applyStatus('closed');
            $ticket->save();
            $ticket->logEvent('status', "Closed automatically: no reply from the client for {$days} days");
            $notifications->autoClosed($ticket, $days);
        }

        $this->info("Closed {$tickets->count()} ticket(s).");

        return self::SUCCESS;
    }
}
