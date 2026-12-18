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

    /* ---------------- for showing the hours to people ---------------- */

    public function hasOpenDays(): bool
    {
        return collect($this->schedule())->contains(fn ($row) => $row->is_open && $row->opens_at && $row->closes_at);
    }

    // The week as short lines, Monday first, with equal days grouped: [['days' => 'Mon - Fri', 'hours' => '09:00 - 17:00'], ...]
    public function weekSummary(): array
    {
        $short = fn (int $d) => substr(BusinessHour::DAYS[$d], 0, 3);
        $groups = [];

        foreach ([1, 2, 3, 4, 5, 6, 0] as $day) {
            $row = $this->schedule()[$day] ?? null;
            $open = $row && $row->is_open && $row->opens_at && $row->closes_at;
            $hours = $open ? substr($row->opens_at, 0, 5).' - '.substr($row->closes_at, 0, 5) : 'Closed';

            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['hours'] === $hours) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'hours' => $hours];
            }
        }

        return array_map(fn ($g) => [
            'days' => $g['from'] === $g['to'] ? $short($g['from']) : $short($g['from']).' - '.$short($g['to']),
            'hours' => $g['hours'],
        ], $groups);
    }

    // Are we open at this moment? ['open' => bool, 'until' => closing time when open, 'next' => next opening time when closed]
    public function status(?CarbonInterface $at = null): array
    {
        $now = Carbon::instance($at ?? now());

        if ($window = $this->window($now)) {
            [$open, $close] = $window;
            if ($now->getTimestamp() >= $open->getTimestamp() && $now->getTimestamp() < $close->getTimestamp()) {
                return ['open' => true, 'until' => $close, 'next' => null];
            }
        }

        for ($i = 0; $i < 15; $i++) {
            if (($window = $this->window($now->copy()->addDays($i))) && $window[0]->greaterThan($now)) {
                return ['open' => false, 'until' => null, 'next' => $window[0]];
            }
        }

        return ['open' => false, 'until' => null, 'next' => null];
    }

    // The next closed days that are still to come.
    public function upcomingHolidays(int $limit = 3)
    {
        return Holiday::where('date', '>=', now()->toDateString())->orderBy('date')->limit($limit)->get();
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
