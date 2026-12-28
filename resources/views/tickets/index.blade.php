@extends('layouts.app')
@section('title', 'Tickets')
@section('content')
@php
    $activeDept = $deptId ? $departments->firstWhere('id', $deptId) : null;
    $count = $tickets->count();
    $caption = \App\Models\Ticket::QUEUES[$queue].' queue'
        .($activeDept ? ', '.$activeDept->name.' department' : '')
        .': '.$count.' ticket'.($count === 1 ? '' : 's');
@endphp
<div class="row g-4">
    <div class="col-lg-3">
        <button class="btn btn-outline-secondary w-100 mb-3 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#queueNav" aria-expanded="false" aria-controls="queueNav">Queues and departments</button>
        <div class="card collapse d-lg-block" id="queueNav"><div class="card-body p-2">
            <div class="text-secondary small fw-semibold px-2 pt-2 pb-1">QUEUES</div>
            <div class="list-group list-group-flush">
                @foreach (\App\Models\Ticket::QUEUES as $key => $label)
                    <a @class(['list-group-item', 'list-group-item-action', 'd-flex', 'justify-content-between', 'align-items-center', 'active' => $queue === $key]) href="{{ route('tickets.index', array_filter(['queue' => $key, 'department' => $deptId ?: null, 'organization' => $organizationId ?: null])) }}"><span>{{ $label }}</span><span class="badge text-bg-light border flex-shrink-0">{{ $counts[$key] }}</span></a>
                @endforeach
            </div>
            <div class="text-secondary small fw-semibold px-2 pt-3 pb-1">DEPARTMENTS</div>
            <div class="list-group list-group-flush">
                <a @class(['list-group-item', 'list-group-item-action', 'active' => ! $deptId]) href="{{ route('tickets.index', ['queue' => $queue]) }}">All departments</a>
                @foreach ($departments as $d)
                    <a @class(['list-group-item', 'list-group-item-action', 'd-flex', 'justify-content-between', 'align-items-center', 'active' => $deptId == $d->id]) href="{{ route('tickets.index', ['queue' => $queue, 'department' => $d->id]) }}"><span class="text-truncate me-2" title="{{ $d->name }}">{{ $d->name }}</span><span class="badge text-bg-light border flex-shrink-0">{{ $d->tickets_count }}</span></a>
                @endforeach
            </div>
        </div></div>
    </div>

    <div class="col-lg-9">
        <div class="row g-3 mb-3">
            @foreach (['open', 'overdue', 'answered', 'closed'] as $key)
                <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3">
                    <div class="text-secondary small">{{ \App\Models\Ticket::QUEUES[$key] }}</div>
                    <div @class(['fs-3', 'fw-semibold', 'text-danger' => $key === 'overdue' && $counts[$key] > 0])>{{ $counts[$key] }}</div>
                </div></div></div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-body pb-2">
                <form class="input-group hd-wrap" method="GET" action="{{ route('tickets.index') }}">
                    <input type="hidden" name="queue" value="{{ $queue }}">
                    @if ($deptId)<input type="hidden" name="department" value="{{ $deptId }}">@endif
                    <input class="form-control" name="q" value="{{ $term }}" aria-label="Search tickets" placeholder="Search by number, subject, client name, client ID or department">
                    <select class="form-select flex-grow-0 w-auto" name="organization" aria-label="Organization">
                        <option value="">Any organization</option>
                        @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected($organizationId == $o->id)>{{ $o->name }}</option>@endforeach
                    </select>
                    <select class="form-select flex-grow-0 w-auto" name="priority" aria-label="Priority">
                        <option value="">Any priority</option>
                        @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)<option value="{{ $key }}" @selected($priority === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                </form>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
                    <span class="text-secondary small">{{ $caption }}</span>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tickets.export', array_filter(['queue' => $queue, 'department' => $deptId ?: null, 'priority' => $priority, 'organization' => $organizationId ?: null, 'q' => $term !== '' ? $term : null])) }}">Export all</a>
                    <button type="submit" form="export-form" class="btn btn-sm btn-primary" id="exportSelected" disabled>Export selected (<span id="selCount">0</span>)</button>
                </div>
            </div>
            <form id="export-form" method="POST" action="{{ route('tickets.export', array_filter(['queue' => $queue, 'department' => $deptId ?: null, 'priority' => $priority, 'organization' => $organizationId ?: null, 'q' => $term !== '' ? $term : null])) }}" class="d-none">@csrf</form>
                <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th style="width:40px"><input class="form-check-input" type="checkbox" id="selectAll" aria-label="Select all tickets on this list"></th><th>Ticket</th><th>Subject</th><th>Client</th><th>Department</th><th>Status</th><th>Priority</th><th>Assigned</th><th>Due</th></tr></thead>
                    <tbody>
                    @forelse ($tickets as $t)
                        <tr>
                            <td><input class="form-check-input export-pick" type="checkbox" name="ids[]" value="{{ $t->id }}" form="export-form" aria-label="Select ticket {{ $t->id }}"></td>
                            <td><a href="{{ route('tickets.show', $t) }}">#{{ $t->id }}</a></td>
                            <td>{{ $t->subject }}</td>
                            <td>{{ $t->client->name }}<div class="text-secondary small">{{ $t->client->client_number }}@if ($t->client->organization) &middot; {{ $t->client->organization->name }}@endif</div></td>
                            <td>{{ $t->department->name }}</td>
                            <td><x-status :value="$t->displayStatus()" /></td>
                            <td><x-priority :value="$t->priority" /></td>
                            <td>{{ $t->assignee?->name ?? 'Unassigned' }}</td>
                            <td @class(['text-secondary' => ! $t->isOverdue(), 'text-danger' => $t->isOverdue(), 'fw-semibold' => $t->isOverdue()])>{{ $t->due_at?->diffForHumans() ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-secondary">No tickets here.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    // Keeps the "Export selected" button and the select-all box in step with the ticks.
    (function () {
        var all = document.getElementById('selectAll'), btn = document.getElementById('exportSelected'), count = document.getElementById('selCount');
        var boxes = Array.prototype.slice.call(document.querySelectorAll('input.export-pick'));
        function sync() {
            var n = boxes.filter(function (b) { return b.checked; }).length;
            count.textContent = n;
            btn.disabled = n === 0;
            if (all) all.checked = boxes.length > 0 && n === boxes.length;
        }
        boxes.forEach(function (b) { b.addEventListener('change', sync); });
        if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
        sync();
    })();
</script>
@endpush
@endsection
