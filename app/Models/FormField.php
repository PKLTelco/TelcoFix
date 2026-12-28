<?php

namespace App\Models;

use App\Services\TicketService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

class FormField extends Model
{
    public const TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'list' => 'List (dropdown)',
        'file' => 'File upload',
    ];

    protected $fillable = ['topic_id', 'department_id', 'label', 'type', 'options', 'required', 'sort_order'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function optionPlans(): HasMany
    {
        return $this->hasMany(FormOptionPlan::class);
    }

    // The SLA plan of one choice, or null when the choice uses the help topic's plan.
    public function slaPlanFor(string $option): ?SlaPlan
    {
        return $this->optionPlans()->where('option', $option)->first()?->slaPlan;
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // The choices of a "list" field, one per line.
    public function optionList(): array
    {
        $lines = preg_split('/\R/', (string) $this->options) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }

    // A client's form for a help topic: the fields of the topic's department, then the topic's own fields.
    public function scopeForTopic(Builder $query, Topic $topic): Builder
    {
        return $query->where('topic_id', $topic->id)->orderBy('sort_order')->orderBy('id');
    }

    // Laravel validation rules for what the client enters.
    public function rules(): array
    {
        $rules = [$this->required ? 'required' : 'nullable'];

        return array_merge($rules, match ($this->type) {
            'textarea' => ['string', 'max:5000'],
            'list' => [Rule::in($this->optionList())],
            'file' => TicketService::fileRules(),
            default => ['string', 'max:255'],
        });
    }
}
