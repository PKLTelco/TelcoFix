<?php

namespace App\Models;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class KbArticle extends Model
{
    protected $fillable = ['kb_category_id', 'title', 'body', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    // Delete the stored files when an article is deleted (the database rows go with it automatically).
    protected static function booted(): void
    {
        static::deleting(function (KbArticle $article) {
            $article->attachments->each(fn (KbAttachment $file) => Storage::disk('local')->delete($file->path));
        });
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(KbAttachment::class)->orderBy('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KbCategory::class, 'kb_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // Clients only ever see published articles.
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like));
    }

    // The body is written in Markdown. Raw HTML and unsafe links are removed, so it is safe to show.
    public function html(): Htmlable
    {
        return new HtmlString(Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    public function excerpt(int $length = 140): string
    {
        return Str::limit(trim(strip_tags(Str::markdown($this->body, ['html_input' => 'strip']))), $length);
    }
}
