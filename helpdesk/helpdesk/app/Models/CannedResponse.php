<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CannedResponse extends Model
{
    // Placeholders staff can use inside a canned reply.
    public const PLACEHOLDERS = [
        '{client_name}' => "the client's name",
        '{client_id}' => "the client's ID (CL-00012)",
        '{ticket_id}' => 'the ticket number',
        '{subject}' => 'the ticket subject',
        '{department}' => "the ticket's department",
        '{agent_name}' => 'the name of the staff member replying',
    ];

    protected $fillable = ['title', 'body'];

    // The reply text with the placeholders filled in for one ticket.
    public function renderFor(Ticket $ticket, User $agent): string
    {
        return strtr($this->body, [
            '{client_name}' => $ticket->client->name,
            '{client_id}' => (string) $ticket->client->client_number,
            '{ticket_id}' => (string) $ticket->id,
            '{subject}' => $ticket->subject,
            '{department}' => $ticket->department->name,
            '{agent_name}' => $agent->name,
        ]);
    }
}
