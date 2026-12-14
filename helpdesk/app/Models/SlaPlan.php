<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaPlan extends Model
{
    protected $fillable = ['name', 'grace_hours', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
