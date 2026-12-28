<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessHour extends Model
{
    public const DAYS = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    public $timestamps = false;

    protected $fillable = ['day_of_week', 'is_open', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return ['is_open' => 'boolean'];
    }
}
