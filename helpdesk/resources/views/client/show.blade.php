@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="wrap">
    <div class="main">
        <div class="card">
            <div class="mut"><a href="{{ route('my.tickets.index') }}">My tickets</a> / #{{ $ticket->id }}</div>
            <div class="row sb" style="margin-top:6px">
                <h1 style="font-size:22px">{{ $ticket->subject }}</h1>
                <span class="bd {{ $ticket->status }}">{{ ucfirst($ticket->status) }}</span>
            </div>
        </div>

        @foreach ($ticket->entries as $e)
            <div class="card">
                <div class="row sb">
                    <b>{{ $e->type === 'reply' ? 'Support · '.$e->author : 'You' }}</b>
                    <span class="mut">{{ $e->created_at->diffForHumans() }}</span>
                </div>
                <p class="pre" style="margin:8px 0 0">{{ $e->body }}</p>
                @include('partials.attachments', ['items' => $e->attachments])
            </div>
        @endforeach

        <form class="card form" method="POST" action="{{ route('my.tickets.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div><label for="body">{{ $ticket->status === 'closed' ? 'Reply to reopen this ticket' : 'Your reply' }}</label><textarea id="body" name="body" rows="4" required>{{ old('body') }}</textarea></div>
            <div><label for="attachment">Attach a file <span class="mut">(optional)</span></label><input id="attachment" type="file" name="attachment"></div>
            @include('partials.error')
            <div><button class="btn" type="submit">Send reply</button></div>
        </form>
    </div>

    <aside class="col">
        <div class="card"><b>Ticket info</b>
            <div class="info">
                <span class="mut">Status</span><span>{{ ucfirst($ticket->status) }}</span>
                <span class="mut">Department</span><span>{{ $ticket->department->name }}</span>
                <span class="mut">Help topic</span><span>{{ $ticket->topic->name }}</span>
                <span class="mut">Handled by</span><span>{{ $ticket->assignee?->name ?? 'Waiting for an agent' }}</span>
                <span class="mut">Opened</span><span>{{ $ticket->created_at->format('M j, Y H:i') }}</span>
            </div></div>
        @if ($ticket->values->isNotEmpty() || $ticket->attachments->whereNull('entry_id')->isNotEmpty())
            <div class="card"><b>Your details</b>
                <div class="info">
                    @foreach ($ticket->values as $v)<span class="mut">{{ $v->label }}</span><span>{{ $v->value }}</span>@endforeach
                </div>
                @include('partials.attachments', ['items' => $ticket->attachments->whereNull('entry_id')])
            </div>
        @endif
    </aside>
</div>
@endsection
