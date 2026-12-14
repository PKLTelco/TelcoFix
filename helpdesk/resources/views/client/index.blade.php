@extends('layouts.app')
@section('title', 'My tickets')
@section('content')
<div class="wrap"><div class="main">
    <div class="row sb">
        <div><h1 style="font-size:22px">My tickets</h1>
            <span class="mut">Client ID: </span><span class="pill">{{ auth()->user()->client_number }}</span></div>
        <a class="btn" href="{{ route('my.tickets.create') }}">New ticket</a>
    </div>
    <div class="tabs" aria-label="Filter tickets">
        <a href="{{ route('my.tickets.index') }}" @class(['on' => ! $status])>All ({{ $all->count() }})</a>
        @foreach (['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'] as $key => $label)
            <a href="{{ route('my.tickets.index', ['status' => $key]) }}" @class(['on' => $status === $key])>{{ $label }} ({{ $all->where('status', $key)->count() }})</a>
        @endforeach
    </div>
    <div class="card np scroll">
        <table>
            <thead><tr><th>Ticket</th><th>Subject</th><th>Help topic</th><th>Department</th><th>Status</th><th>Last updated</th><th>Created</th></tr></thead>
            <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td><a href="{{ route('my.tickets.show', $t) }}">#{{ $t->id }}</a></td>
                    <td><a href="{{ route('my.tickets.show', $t) }}">{{ $t->subject }}</a></td>
                    <td>{{ $t->topic->name }}</td>
                    <td>{{ $t->department->name }}</td>
                    <td><span class="bd {{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                    <td class="mut">{{ $t->updated_at->diffForHumans() }}</td>
                    <td class="mut">{{ $t->created_at->format('M j, Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="mut">You have no tickets here yet. <a href="{{ route('my.tickets.create') }}">Open your first ticket</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div></div>
@endsection
