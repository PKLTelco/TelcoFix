<?php

namespace App\Models;

use App\Services\BusinessHours;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SlaPlan extends Model
{
    protected $fillable = ['name', 'grace_hours', 'is_default', 'use_business_hours'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'use_business_hours' => 'boolean'];
    }

    // When a ticket that starts at $start is due under this plan.
    public function dueFrom(CarbonInterface $start): Carbon
    {
        if ($this->use_business_hours) {
            return app(BusinessHours::class)->addHours($start, (int) $this->grace_hours);
        }

        return Carbon::instance($start)->addHours((int) $this->grace_hours);
    }
}
