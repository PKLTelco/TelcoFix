@php
    $hours = app(\App\Services\BusinessHours::class);
@endphp
@if ($hours->hasOpenDays())
    @php
        $status = $hours->status();
        $summary = $hours->weekSummary();
        $holidays = $hours->upcomingHolidays();
    @endphp
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h2 class="h6 mb-0">Support hours</h2>
            @if ($status['open'])
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">Open now</span>
            @else
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Closed now</span>
            @endif
        </div>
        <p class="small mb-2">
            @if ($status['open'])
                We are open until {{ $status['until']->format('H:i') }}.
            @elseif ($status['next'])
                We reopen {{ $status['next']->isToday() ? 'today' : ($status['next']->isTomorrow() ? 'tomorrow' : $status['next']->format('l, M j')) }} at {{ $status['next']->format('H:i') }}. You can still open a ticket now.
            @else
                We are closed. You can still open a ticket and we will reply when we are back.
            @endif
        </p>
        <table class="table table-sm small mb-2"><tbody>
            @foreach ($summary as $row)
                <tr><td class="ps-0 text-secondary">{{ $row['days'] }}</td><td class="text-end pe-0">{{ $row['hours'] }}</td></tr>
            @endforeach
        </tbody></table>
        @if ($holidays->isNotEmpty())
            <div class="small"><span class="text-secondary">Closed on:</span>
                @foreach ($holidays as $h)<div>{{ \Illuminate\Support\Carbon::parse($h->date)->format('D, M j') }} &middot; {{ $h->name }}</div>@endforeach
            </div>
        @endif
        <div class="text-secondary small mt-2">Times are {{ config('app.timezone') }}.</div>
    </div></div>
@endif
