<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = ['subject', 'client_id', 'department_id', 'topic_id', 'sla_plan_id', 'status', 'assignee_id', 'due_at', 'priority', 'merged_into_id'];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
            'first_response_at' => 'datetime',
            'closed_at' => 'datetime',
            'rated_at' => 'datetime',
        ];
    }

    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    // Queues shown in the staff sidebar: key => label.
    public const QUEUES = [
        'open' => 'Open',
        'mine' => 'My Tickets',
        'overdue' => 'Overdue',
        'answered' => 'Answered',
        'closed' => 'Closed',
        'declined' => 'Declined',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function slaPlan(): BelongsTo
    {
        return $this->belongsTo(SlaPlan::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    // Oldest first. After a merge the moved messages slot into the right place by their date.
    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class)->orderBy('created_at')->orderBy('id');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'merged_into_id');
    }

    // Duplicate tickets that were merged into this one.
    public function mergedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'merged_into_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderBy('id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(TicketValue::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_at !== null && $this->due_at->isPast();
    }

    // Status shown to staff: "overdue" replaces "open" once the due time has passed.
    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }

    // Change the status and keep the closing time right (set when closed, cleared when reopened).
    public function applyStatus(string $status): void
    {
        $this->status = $status;
        $this->closed_at = in_array($status, ['closed', 'declined'], true) ? ($this->closed_at ?? now()) : null;
    }

    // Add a line to the ticket's activity history. $by = null means the system did it.
    public function logEvent(string $type, ?string $detail = null, ?User $by = null): void
    {
        $this->events()->create(['type' => $type, 'detail' => $detail, 'user_id' => $by?->id]);
    }

    // Start the SLA clock again (used when a ticket is reopened or the client replies).
    public function resetDue(): void
    {
        $this->due_at = $this->slaPlan ? $this->slaPlan->dueFrom(now()) : now()->addHours(config('helpdesk.sla_hours'));
        $this->overdue_notified_at = null; // allow a new overdue email for the new due time
    }

    // Admins see everything. Agents see their departments' tickets and anything assigned to them.
    // With HELPDESK_OFFICE_ISOLATION on, an agent who belongs to an office only sees tickets of that office's clients.
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        $ids = $user->departments()->pluck('departments.id')->all();
        $isolate = config('helpdesk.office_isolation') && $user->organization_id;

        return $query->where(fn ($w) => $w
            ->where(fn ($dept) => $dept
                ->whereIn('department_id', $ids)
                ->when($isolate, fn ($q) => $q->whereHas('client', fn ($c) => $c->where('organization_id', $user->organization_id))))
            ->orWhere('assignee_id', $user->id));
    }

    public function scopeQueue(Builder $query, string $queue, User $user): Builder
    {
        return match ($queue) {
            'mine' => $query->where('assignee_id', $user->id)->whereNotIn('status', ['closed', 'declined']),
            'declined' => $query->where('status', 'declined'),
            'overdue' => $query->where('status', 'open')->where('due_at', '<', now()),
            'answered' => $query->where('status', 'answered'),
            'closed' => $query->where('status', 'closed'),
            default => $query->where('status', 'open'),
        };
    }
}
