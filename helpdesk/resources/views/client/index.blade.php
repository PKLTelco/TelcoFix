@extends('layouts.app')
@section('title', 'My tickets')
@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">My tickets</h1>
        <span class="text-secondary">Client ID:</span> <span class="badge bg-primary-subtle text-primary-emphasis">{{ auth()->user()->client_number }}</span>
    </div>
    <a class="btn btn-primary" href="{{ route('my.tickets.create') }}">New ticket</a>
</div>

<ul class="nav nav-pills mb-3 gap-1" aria-label="Filter tickets">
    <li class="nav-item"><a @class(['nav-link', 'active' => ! $status]) href="{{ route('my.tickets.index') }}">All ({{ $all->count() }})</a></li>
    @foreach (['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'] as $key => $label)
        <li class="nav-item"><a @class(['nav-link', 'active' => $status === $key]) href="{{ route('my.tickets.index', ['status' => $key]) }}">{{ $label }} ({{ $all->where('status', $key)->count() }})</a></li>
    @endforeach
</ul>

<div class="row g-4">
<div class="col-xl-9">
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Ticket</th><th>Subject</th><th>Help topic</th><th>Department</th><th>Status</th><th>Last updated</th><th>Created</th></tr></thead>
            <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td><a href="{{ route('my.tickets.show', $t) }}">#{{ $t->id }}</a></td>
                    <td><a href="{{ route('my.tickets.show', $t) }}">{{ $t->subject }}</a></td>
                    <td>{{ $t->topic->name }}</td>
                    <td>{{ $t->department->name }}</td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="text-secondary">{{ $t->updated_at->diffForHumans() }}</td>
                    <td class="text-secondary">{{ $t->created_at->format('M j, Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary">You have no tickets here yet. <a href="{{ route('my.tickets.create') }}">Open your first ticket</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
<div class="col-xl-3">
    @include('partials.support-hours')
</div>
</div>
@endsection
