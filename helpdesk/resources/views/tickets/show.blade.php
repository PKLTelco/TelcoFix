@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="wrap">
    <div class="main">
        <div class="card">
            <div class="mut"><a href="{{ route('tickets.index') }}">Tickets</a> / #{{ $ticket->id }}</div>
            <div class="row sb" style="margin-top:6px">
                <h1 style="font-size:22px">{{ $ticket->subject }}</h1>
                <span class="bd {{ $ticket->displayStatus() }}">{{ ucfirst($ticket->displayStatus()) }}</span>
            </div>
            <div class="row" style="margin-top:12px">
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="assignee_id" value="{{ $ticket->assignee_id == auth()->id() ? '' : auth()->id() }}">
                    <button class="btn alt" type="submit">{{ $ticket->assignee_id == auth()->id() ? 'Unassign' : 'Assign to me' }}</button>
                </form>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $ticket->status === 'closed' ? 'open' : 'closed' }}">
                    <button class="btn alt" type="submit">{{ $ticket->status === 'closed' ? 'Reopen' : 'Close ticket' }}</button>
                </form>
            </div>
            @if ($errors->has('assignee_id'))<div class="err" role="alert" style="margin-top:10px">{{ $errors->first('assignee_id') }}</div>@endif
        </div>

        @foreach ($ticket->entries as $e)
            <div @class(['card', 'note' => $e->type === 'note'])>
                <div class="row sb">
                    <b>{{ match ($e->type) { 'reply' => 'Reply · '.$e->author, 'note' => 'Internal note · '.$e->author, default => $e->author } }}</b>
                    <span class="mut">{{ $e->created_at->diffForHumans() }}</span>
                </div>
                <p class="pre" style="margin:8px 0 0">{{ $e->body }}</p>
                @include('partials.attachments', ['items' => $e->attachments])
            </div>
        @endforeach

        <form class="card form" method="POST" action="{{ route('tickets.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div><label for="body">Response</label><textarea id="body" name="body" rows="4" required>{{ old('body') }}</textarea></div>
            <div><label for="attachment">Attach a file <span class="mut">(optional)</span></label><input id="attachment" type="file" name="attachment"></div>
            @if (! $errors->has('assignee_id')) @include('partials.error') @endif
            <div class="row">
                <button class="btn" type="submit" name="type" value="reply">Post reply</button>
                <button class="btn alt" type="submit" name="type" value="note">Add internal note</button>
            </div>
        </form>
    </div>

    <aside class="col">
        <div class="card">
            <b>Ticket info</b>
            <div class="info">
                <span class="mut">Status</span><span>{{ ucfirst($ticket->status) }}</span>
                <span class="mut">Department</span><span>{{ $ticket->department->name }}</span>
                <span class="mut">Help topic</span><span>{{ $ticket->topic->name }}</span>
                <span class="mut">Assigned</span><span>{{ $ticket->assignee?->name ?? 'Unassigned' }}</span>
                <span class="mut">SLA plan</span><span>{{ $ticket->slaPlan ? $ticket->slaPlan->name.' ('.$ticket->slaPlan->grace_hours.'h'.($ticket->slaPlan->use_business_hours ? ', business hours' : '').')' : 'None' }}</span>
                <span class="mut">Due</span><span @class(['due-late' => $ticket->isOverdue()])>{{ $ticket->due_at?->format('M j, H:i') ?? '-' }}@if ($ticket->due_at)<br><span class="mut">{{ $ticket->due_at->diffForHumans() }}</span>@endif</span>
            </div>
        </div>
        <div class="card">
            <b>Client</b>
            <p style="margin:8px 0 0">{{ $ticket->client->name }} <span class="pill">{{ $ticket->client->client_number }}</span><br><span class="mut">{{ $ticket->client->email }}</span></p>
        </div>
        @if ($ticket->values->isNotEmpty() || $ticket->attachments->whereNull('entry_id')->isNotEmpty())
            <div class="card">
                <b>Submitted details</b>
                <div class="info">
                    @foreach ($ticket->values as $v)<span class="mut">{{ $v->label }}</span><span>{{ $v->value }}</span>@endforeach
                </div>
                @include('partials.attachments', ['items' => $ticket->attachments->whereNull('entry_id')])
            </div>
        @endif
        <form class="card form" method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf @method('PATCH')
            <label for="assignee_id">Assign to</label>
            <select id="assignee_id" name="assignee_id">
                <option value="">Unassigned</option>
                @foreach ($assignable as $s)
                    <option value="{{ $s->id }}" @selected($ticket->assignee_id == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <div class="mut" style="font-size:12px">Admins and agents of the {{ $ticket->department->name }} department.</div>
            <button class="btn alt" type="submit">Save assignment</button>
        </form>
    </aside>
</div>
@endsection
