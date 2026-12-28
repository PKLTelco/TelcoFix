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

            // A picked dropdown choice can carry its own plan (e.g. "Manager needed" = 8 hours).
            // If several answers carry a plan, the shortest one applies.
            $choicePlan = null;
            foreach ($fields as $field) {
                $picked = trim((string) ($answers[$field->id] ?? ''));
                $candidate = $field->type === 'list' && $picked !== '' ? $field->slaPlanFor($picked) : null;
                if ($candidate && (! $choicePlan || $candidate->grace_hours < $choicePlan['plan']->grace_hours)) {
                    $choicePlan = ['plan' => $candidate, 'label' => $field->label, 'value' => $picked];
                }
            }
            if ($choicePlan) {
                $plan = $choicePlan['plan'];
            }

            $agent = $this->pickAgent($department, $client);
            $ticket = new Ticket([
                'subject' => $subject,
                'client_id' => $client->id,
                'department_id' => $department->id,
                'topic_id' => $topic->id,
                'sla_plan_id' => $plan?->id,
                'status' => 'open',
                'assignee_id' => $agent?->id,
                'priority' => $topic->priority ?: 'normal',
            ]);
            // Due time: plain hours, or working hours only when the plan is set to business hours.
            $ticket->due_at = $plan ? $plan->dueFrom(now()) : now()->addHours(config('helpdesk.sla_hours'));
            $ticket->save();

            $ticket->entries()->create(['type' => 'message', 'author' => $client->name, 'body' => $message]);
            $ticket->logEvent('created', 'Ticket created', $client);
            if ($choicePlan) {
                $ticket->logEvent('sla', "SLA plan {$choicePlan['plan']->name} set by \"{$choicePlan['value']}\" ({$choicePlan['label']})", $client);
            }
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
    // If the client belongs to an organization (office), an agent of that same office is preferred.
    public function pickAgent(Department $department, ?User $client = null): ?User
    {
        $agents = fn () => $department->users()
            ->where('users.role', 'agent')
            ->withCount(['assignedTickets as open_load' => fn ($q) => $q->whereIn('status', ['open', 'answered'])])
            ->orderBy('open_load')
            ->orderBy('users.id');

        if (config('helpdesk.prefer_same_office') && $client?->organization_id) {
            $local = $agents()->where('users.organization_id', $client->organization_id)->first();
            if ($local) {
                return $local;
            }
        }

        return $agents()->first();
    }

    // Merges a duplicate ticket ($source) into $target. Both must belong to the same client (checked by the caller).
    // The messages and their files move to the target, the source is closed and points at the target.
    public function merge(Ticket $source, Ticket $target, User $by): void
    {
        DB::transaction(function () use ($source, $target, $by) {
            $sourceWasOpen = $source->status === 'open';

            $entryIds = Entry::where('ticket_id', $source->id)->pluck('id');
            Entry::where('ticket_id', $source->id)->update(['ticket_id' => $target->id]);
            // Files that came with a message move too. Files from the original form stay with the closed ticket.
            Attachment::where('ticket_id', $source->id)->whereIn('entry_id', $entryIds)->update(['ticket_id' => $target->id]);

            $target->entries()->create([
                'type' => 'note',
                'author' => 'System',
                'body' => "Ticket #{$source->id} (\"{$source->subject}\") was merged into this ticket by {$by->name}. Its messages are included in this conversation.",
            ]);

            $source->merged_into_id = $target->id;
            $source->applyStatus('closed');
            $source->save();
            $source->logEvent('merged', "Merged into ticket #{$target->id}", $by);
            $target->logEvent('merged', "Ticket #{$source->id} was merged into this ticket", $by);

            // An open request now sits in the target, so the target must be open to be answered.
            if ($sourceWasOpen && $target->status !== 'open') {
                $target->applyStatus('open');
                $target->resetDue();
                $target->save();
                $target->logEvent('status', 'Reopened because an open ticket was merged into it', $by);
            }
        });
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
