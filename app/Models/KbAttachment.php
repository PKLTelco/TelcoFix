<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KbAttachment extends Model
{
    protected $fillable = ['kb_article_id', 'original_name', 'path', 'mime', 'size'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(KbArticle::class, 'kb_article_id');
    }
}
