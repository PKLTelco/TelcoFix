@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $duration = fn ($m) => $m === null ? 'No data yet' : \Carbon\CarbonInterval::minutes($m)->cascade()->forHumans(['short' => true, 'parts' => 2]);
    $maxDept = max(1, $byDepartment->max('active_count'));
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Dashboard</h1>
    <a class="btn btn-outline-primary" href="{{ route('tickets.index') }}">Go to tickets</a>
</div>

<div class="row g-3 mb-4">
    @foreach ([['Open', $open, null], ['Overdue', $overdue, $overdue > 0 ? 'text-danger' : null], ['Answered', $answered, null], ['Unassigned', $unassigned, $unassigned > 0 ? 'text-warning-emphasis' : null], ['Declined', $declined, null], ['Opened (7 days)', $created7, null], ['Closed (7 days)', $closed7, null]] as [$label, $value, $class])
        <div class="col-6 col-md-4 col-xl-2"><div class="card h-100"><div class="card-body py-3">
            <div class="text-secondary small">{{ $label }}</div>
            <div class="fs-2 fw-semibold {{ $class }}">{{ $value }}</div>
        </div></div></div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small">Average first response <span class="fw-normal">(last 30 days)</span></div>
        <div class="fs-4 fw-semibold">{{ $duration($avgFirstResponse) }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small">Average time to close <span class="fw-normal">(last 30 days)</span></div>
        <div class="fs-4 fw-semibold">{{ $duration($avgResolution) }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small">Client satisfaction</div>
        <div class="fs-4 fw-semibold">{{ $ratingAverage !== null ? $ratingAverage.' / 5' : 'No ratings yet' }}</div>
        @if ($ratingCount)<div class="text-secondary small">from {{ $ratingCount }} {{ $ratingCount === 1 ? 'rating' : 'ratings' }}</div>@endif
    </div></div></div>
</div>

<div class="card mb-4"><div class="card-body">
    <h2 class="h6 mb-3">Tickets opened per day (last 14 days)</h2>
    <div class="d-flex align-items-end gap-1" style="height:140px" role="img" aria-label="Bar chart of tickets opened per day">
        @foreach ($perDay as $d)
            <div class="flex-fill d-flex flex-column justify-content-end align-items-center h-100" title="{{ $d['label'] }}: {{ $d['count'] }}">
                <span class="small text-secondary">{{ $d['count'] ?: '' }}</span>
                <div class="w-100 rounded-top" style="height:{{ round($d['count'] / $maxPerDay * 100) }}%;min-height:{{ $d['count'] ? '4px' : '1px' }};background:{{ $d['count'] ? 'var(--hd-primary)' : '#CBD3DD' }}"></div>
            </div>
        @endforeach
    </div>
    <div class="d-flex gap-1 mt-1">
        @foreach ($perDay as $d)<div class="flex-fill text-center text-secondary" style="font-size:.7rem">{{ $d['short'] }}</div>@endforeach
    </div>
</div></div>

<div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h6 mb-3">Active tickets by department</h2>
        @forelse ($byDepartment as $d)
            <div class="mb-3">
                <div class="d-flex justify-content-between small"><span>{{ $d->name }}</span><span class="fw-semibold">{{ $d->active_count }}</span></div>
                <div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ round($d->active_count / $maxDept * 100) }}%"></div></div>
            </div>
        @empty
            <div class="text-secondary">No departments.</div>
        @endforelse
    </div></div></div>

    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h6 mb-3">Active tickets by priority</h2>
        <table class="table table-sm mb-0"><tbody>
            @foreach ($byPriority as $key => $row)
                <tr><td><x-priority :value="$key" /></td><td class="text-end fw-semibold">{{ $row['count'] }}</td></tr>
            @endforeach
        </tbody></table>
    </div></div></div>

    @if ($agents)
        <div class="col-12"><div class="card"><div class="card-body">
            <h2 class="h6 mb-3">Agent workload</h2>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Agent</th><th class="text-end">Active tickets</th><th class="text-end">Overdue</th></tr></thead>
                <tbody>
                @forelse ($agents as $a)
                    <tr><td>{{ $a->name }}</td><td class="text-end">{{ $a->active_count }}</td><td @class(['text-end', 'text-danger fw-semibold' => $a->overdue_count > 0])>{{ $a->overdue_count }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-secondary">No agents yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div></div></div>
    @endif
</div>
@endsection
