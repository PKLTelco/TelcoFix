<?php

namespace App\Console\Commands;

use App\Mail\TicketNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestEmail extends Command
{
    protected $signature = 'helpdesk:test-email {address}';

    protected $description = 'Send a test email to check your mail settings';

    public function handle(): int
    {
        Mail::to($this->argument('address'))->send(new TicketNotification(
            'HelpDesk test email', 'It works', ['Your mail settings are correct.'], null, url('/'), 'Open HelpDesk'
        ));
        $this->info('Sent (mailer: '.config('mail.default').'). If the mailer is "log", read storage/logs/laravel.log.');

        return self::SUCCESS;
    }
}
