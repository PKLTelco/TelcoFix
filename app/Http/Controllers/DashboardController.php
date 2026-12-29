<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

// Numbers for staff: workload, response times, ratings. Agents see their departments, admins see everything.
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $visible = fn () => Ticket::visibleTo($user);

        // Tickets from the last 30 days are enough for the averages and the daily chart.
        $recent = $visible()->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->get(['id', 'created_at', 'first_response_at', 'closed_at']);

        $minutes = fn ($from, $to) => ($to->getTimestamp() - $from->getTimestamp()) / 60;
        $average = fn ($values) => $values->isEmpty() ? null : (int) round($values->avg());

        // Tickets opened per day for the last 14 days (oldest first).
        $perDay = collect(range(13, 0))->map(function ($ago) use ($recent) {
            $day = now()->subDays($ago)->startOfDay();

            return ['label' => $day->format('M j'), 'short' => $day->format('D'), 'count' => $recent->filter(fn ($t) => $t->created_at->isSameDay($day))->count()];
        });

        $ratings = $visible()->whereNotNull('rating')->get(['rating']);

        return view('dashboard', [
            'open' => $visible()->where('status', 'open')->count(),
            'overdue' => $visible()->queue('overdue', $user)->count(),
            'answered' => $visible()->where('status', 'answered')->count(),
            'declined' => $visible()->where('status', 'declined')->count(),
            'unassigned' => $visible()->whereNotIn('status', ['closed', 'declined'])->whereNull('assignee_id')->count(),
            'created7' => $visible()->where('created_at', '>=', now()->subDays(7))->count(),
            'closed7' => $visible()->where('closed_at', '>=', now()->subDays(7))->count(),
            'avgFirstResponse' => $average($recent->whereNotNull('first_response_at')->map(fn ($t) => $minutes($t->created_at, $t->first_response_at))),
            'avgResolution' => $average($recent->whereNotNull('closed_at')->map(fn ($t) => $minutes($t->created_at, $t->closed_at))),
            'ratingAverage' => $ratings->isEmpty() ? null : round($ratings->avg('rating'), 1),
            'ratingCount' => $ratings->count(),
            'perDay' => $perDay,
            'maxPerDay' => max(1, $perDay->max('count')),
            'byDepartment' => Department::withCount(['tickets as active_count' => fn ($q) => $q->visibleTo($user)->whereNotIn('status', ['closed', 'declined'])])
                ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->departments()->pluck('departments.id')->all()))
                ->orderBy('name')->get(),
            'byPriority' => collect(Ticket::PRIORITIES)->map(fn ($label, $key) => [
                'label' => $label,
                'count' => $visible()->whereNotIn('status', ['closed', 'declined'])->where('priority', $key)->count(),
            ]),
            // Who is carrying how much (admins only).
            'agents' => $user->isAdmin()
                ? User::where('role', 'agent')->withCount([
                    'assignedTickets as active_count' => fn ($q) => $q->whereIn('status', ['open', 'answered']),
                    'assignedTickets as overdue_count' => fn ($q) => $q->where('status', 'open')->where('due_at', '<', now()),
                ])->orderBy('name')->get()
                : null,
        ]);
    }
}
