<?php

namespace App\Services;

use App\Models\BusinessHour;
use App\Models\Holiday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

// Adds working hours to a start time, skipping nights, closed days and holidays.
class BusinessHours
{
    private ?array $schedule = null;
    private ?array $holidays = null;

    public function addHours(CarbonInterface $start, int $hours): Carbon
    {
        $remaining = $hours * 60; // minutes of working time still to add
        $cursor = Carbon::instance($start);

        // Walk forward one day at a time (the limit stops an endless loop if no day is open).
        for ($i = 0; $i < 3 * 366 && $remaining > 0; $i++) {
            if ($window = $this->window($cursor)) {
                [$open, $close] = $window;
                $from = $cursor->greaterThan($open) ? $cursor->copy() : $open->copy();
                $available = intdiv($close->getTimestamp() - $from->getTimestamp(), 60);

                if ($available > 0) {
                    if ($available >= $remaining) {
                        return $from->addMinutes($remaining);
                    }
                    $remaining -= $available;
                }
            }
            $cursor = $cursor->copy()->addDay()->startOfDay();
        }

        // No working time is set up (for example every day is closed): use plain hours.
        return Carbon::instance($start)->addHours($hours);
    }

    // Opening and closing time of the day that $day falls on, or null when closed.
    private function window(Carbon $day): ?array
    {
        $row = $this->schedule()[$day->dayOfWeek] ?? null;
        if (! $row || ! $row->is_open || ! $row->opens_at || ! $row->closes_at) {
            return null;
        }
        if (in_array($day->toDateString(), $this->holidays(), true)) {
            return null;
        }

        $open = $day->copy()->setTimeFromTimeString($row->opens_at);
        $close = $day->copy()->setTimeFromTimeString($row->closes_at);

        return $close->greaterThan($open) ? [$open, $close] : null;
    }

    private function schedule(): array
    {
        return $this->schedule ??= BusinessHour::all()->keyBy('day_of_week')->all();
    }

    private function holidays(): array
    {
        return $this->holidays ??= Holiday::pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->all();
    }
}
