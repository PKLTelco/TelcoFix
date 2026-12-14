<?php

namespace App\Models;

use App\Services\TicketService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class FormField extends Model
{
    public const TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'list' => 'List (dropdown)',
        'file' => 'File upload',
    ];

    protected $fillable = ['topic_id', 'label', 'type', 'options', 'required', 'sort_order'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    // The choices of a "list" field, one per line.
    public function optionList(): array
    {
        $lines = preg_split('/\R/', (string) $this->options) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }

    // Fields that apply to a help topic: the ones for all topics plus that topic's own.
    public function scopeForTopic(Builder $query, int $topicId): Builder
    {
        return $query->where(fn ($w) => $w->whereNull('topic_id')->orWhere('topic_id', $topicId))
            ->orderBy('sort_order')->orderBy('id');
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
