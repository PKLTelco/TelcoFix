@extends('layouts.app')
@section('title', 'Tickets')
@section('content')
<div class="wrap">
    <aside class="card side" aria-label="Queues">
        <div class="h">QUEUES</div>
        @foreach (\App\Models\Ticket::QUEUES as $key => $label)
            <a href="{{ route('tickets.index', ['queue' => $key]) }}" @class(['q', 'on' => $queue === $key])>{{ $label }}<span>{{ $counts[$key] }}</span></a>
        @endforeach
        <div class="h">DEPARTMENTS</div>
        @foreach ($departments as $d)
            <div class="q">{{ $d->name }}<span>{{ $d->tickets_count }}</span></div>
        @endforeach
    </aside>

    <div class="main">
        <div class="stats">
            @foreach (['open', 'overdue', 'answered', 'closed'] as $key)
                <div class="card"><span class="mut">{{ \App\Models\Ticket::QUEUES[$key] }}</span><strong>{{ $counts[$key] }}</strong></div>
            @endforeach
        </div>

        <div class="card np">
            <form class="row" method="GET" action="{{ route('tickets.index') }}" style="padding:14px">
                <input type="hidden" name="queue" value="{{ $queue }}">
                <input class="grow" style="min-width:200px" name="q" value="{{ $term }}" aria-label="Search tickets" placeholder="Search by number, subject, client name, client ID or department">
                <button class="btn alt" type="submit">Search</button>
            </form>
            <div class="scroll">
                <table>
                    <caption class="mut" style="text-align:left;padding:0 14px 8px">{{ \App\Models\Ticket::QUEUES[$queue] }} queue, {{ $tickets->count() }} ticket{{ $tickets->count() === 1 ? '' : 's' }}</caption>
                    <thead><tr><th>Ticket</th><th>Subject</th><th>Client</th><th>Department</th><th>Status</th><th>Assigned</th><th>Due</th></tr></thead>
                    <tbody>
                    @forelse ($tickets as $t)
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}">#{{ $t->id }}</a></td>
                            <td>{{ $t->subject }}</td>
                            <td>{{ $t->client->name }}<br><span class="mut">{{ $t->client->client_number }}</span></td>
                            <td>{{ $t->department->name }}</td>
                            <td><span class="bd {{ $t->displayStatus() }}">{{ ucfirst($t->displayStatus()) }}</span></td>
                            <td>{{ $t->assignee?->name ?? 'Unassigned' }}</td>
                            <td @class(['mut', 'due-late' => $t->isOverdue()])>{{ $t->due_at?->diffForHumans() ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mut">No tickets in this queue.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
