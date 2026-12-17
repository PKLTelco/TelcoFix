<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Department;
use App\Models\Entry;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    // Validation rules for any uploaded file.
    public static function fileRules(): array
    {
        return ['file', 'max:'.config('helpdesk.max_upload_kb'), 'mimes:'.config('helpdesk.allowed_files')];
    }

    // Creates a ticket: picks the SLA plan, sets the due time, assigns an agent, saves the form answers.
    public function create(User $client, Topic $topic, string $subject, string $message, iterable $fields, array $answers, array $files): Ticket
    {
        $ticket = DB::transaction(function () use ($client, $topic, $subject, $message, $fields, $answers, $files) {
            $department = $topic->department;

            // SLA plan: the help topic's plan, else the department's, else the default plan.
            $plan = $topic->slaPlan ?? $department->slaPlan ?? SlaPlan::where('is_default', true)->first();

            $agent = $this->pickAgent($department);
            $ticket = new Ticket([
                'subject' => $subject,
                'client_id' => $client->id,
                'department_id' => $department->id,
                'topic_id' => $topic->id,
                'sla_plan_id' => $plan?->id,
                'status' => 'open',
                'assignee_id' => $agent?->id,
            ]);
            // Due time: plain hours, or working hours only when the plan is set to business hours.
            $ticket->due_at = $plan ? $plan->dueFrom(now()) : now()->addHours(config('helpdesk.sla_hours'));
            $ticket->save();

            $ticket->entries()->create(['type' => 'message', 'author' => $client->name, 'body' => $message]);
            $ticket->logEvent('created', 'Ticket created', $client);
            $ticket->logEvent('assigned', $agent ? "Assigned automatically to {$agent->name}" : 'No agent works in this department, so the ticket is unassigned', null);

            foreach ($fields as $field) {
                if ($field->type === 'file') {
                    if (isset($files[$field->id])) {
                        $this->storeFile($ticket, $files[$field->id], null, $field->id);
                    }
                    continue;
                }
                $value = trim((string) ($answers[$field->id] ?? ''));
                if ($value !== '') {
                    $ticket->values()->create(['form_field_id' => $field->id, 'label' => $field->label, 'value' => $value]);
                }
            }

            return $ticket;
        });

        $this->notifications->ticketCreated($ticket); // after the ticket is saved

        return $ticket;
    }

    // Automatic assignment: the agent in the department with the fewest open tickets.
    public function pickAgent(Department $department): ?User
    {
        return $department->users()
            ->where('users.role', 'agent')
            ->withCount(['assignedTickets as open_load' => fn ($q) => $q->whereIn('status', ['open', 'answered'])])
            ->orderBy('open_load')
            ->orderBy('users.id')
            ->first();
    }

    // Saves an uploaded file in storage/app (private) and records it.
    public function storeFile(Ticket $ticket, UploadedFile $file, ?Entry $entry = null, ?int $fieldId = null): Attachment
    {
        $name = Str::limit($file->getClientOriginalName(), 200, '');
        $size = $file->getSize();
        $mime = $file->getClientMimeType();
        $path = $file->store('tickets/'.$ticket->id, 'local');

        return $ticket->attachments()->create([
            'entry_id' => $entry?->id,
            'form_field_id' => $fieldId,
            'original_name' => $name,
            'path' => $path,
            'mime' => $mime,
            'size' => $size,
        ]);
    }
}
