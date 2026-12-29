@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body">
            <div class="small text-secondary"><a href="{{ route('my.tickets.index') }}">My tickets</a> / #{{ $ticket->id }}</div>
            <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                <h1 class="h4 mb-0">{{ $ticket->subject }}</h1>
                <x-status :value="$ticket->status" />
            </div>
        </div></div>

        @if ($ticket->status === 'declined')
            <div class="alert alert-secondary">This request was declined. Only our staff can reopen it.</div>
        @endif

        @if ($ticket->mergedInto)
            <div class="alert alert-info">This ticket was combined with <a href="{{ route('my.tickets.show', $ticket->mergedInto) }}">ticket #{{ $ticket->mergedInto->id }}</a>. Please continue there.</div>
        @endif

        @if ($ticket->status === 'closed' && ! $ticket->mergedInto)
            <form class="card mb-3 border-primary-subtle" method="POST" action="{{ route('my.tickets.rate', $ticket) }}">
                @csrf
                <div class="card-body">
                    <h2 class="h6">{{ $ticket->rating ? 'Your rating' : 'How did we do?' }}</h2>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        @for ($i = 1; $i <= 5; $i++)
                            <div class="form-check"><input class="form-check-input" type="radio" name="rating" id="rate{{ $i }}" value="{{ $i }}" @checked(old('rating', $ticket->rating) == $i) required><label class="form-check-label" for="rate{{ $i }}">{{ $i }} {{ $i === 1 ? '(poor)' : ($i === 5 ? '(excellent)' : '') }}</label></div>
                        @endfor
                    </div>
                    <label for="rating_comment" class="form-label">Comment <span class="text-secondary fw-normal">(optional)</span></label>
                    <textarea id="rating_comment" name="rating_comment" rows="2" class="form-control">{{ old('rating_comment', $ticket->rating_comment) }}</textarea>
                    @error('rating')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-primary mt-3" type="submit">{{ $ticket->rating ? 'Update rating' : 'Send rating' }}</button>
                </div>
            </form>
        @endif

        @if ($index->count() > 5)
<div class="card mb-3"><div class="card-body py-2"><details><summary class="fw-semibold">Jump to a message ({{ $index->count() }})</summary>
<ul class="list-unstyled small mt-2 mb-0" style="max-height:280px;overflow-y:auto">
@foreach ($index as $i)<li class="mb-1"><a href="{{ request()->fullUrlWithQuery(['page' => $i['page']]) }}#entry-{{ $i['id'] }}">Page {{ $i['page'] }} &middot; {{ $i['author'] }}: {{ $i['preview'] }}</a></li>@endforeach
</ul></details></div></div>
@endif
@foreach ($entries as $e)
<div id="entry-{{ $e->id }}" style="scroll-margin-top:90px">
            <div class="card mb-3"><div class="card-body">
                <div class="d-flex justify-content-between"><strong>{{ $e->type === 'reply' ? 'Support · '.$e->author : 'You' }}</strong><span class="text-secondary small">{{ $e->created_at->diffForHumans() }}</span></div>
                <p class="pre-wrap mt-2 mb-0">{{ $e->body }}</p>
                @include('partials.attachments', ['items' => $e->attachments])
            </div></div>
        </div>
@endforeach
@if ($entries->hasPages())<div class="d-flex justify-content-center mb-3">{{ $entries->links() }}</div>@endif

        @unless ($ticket->mergedInto || $ticket->status === 'declined')
        <form class="card" method="POST" action="{{ route('my.tickets.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="mb-3"><label for="body" class="form-label">{{ $ticket->status === 'closed' ? 'Reply to reopen this ticket' : 'Your reply' }}</label><textarea id="body" name="body" rows="4" class="form-control" required>{{ old('body') }}</textarea></div>
                <div class="mb-3"><label for="attachment" class="form-label">Attach a file <span class="text-secondary fw-normal">(optional)</span></label><input id="attachment" type="file" name="attachment" class="form-control"></div>
                @include('partials.error')
                <button class="btn btn-primary mt-3" type="submit">Send reply</button>
            </div>
        </form>
        @endunless
    </div>

    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <h2 class="h6">Ticket info</h2>
            <dl class="row mb-0 small">
                <dt class="col-5 text-secondary fw-normal">Status</dt><dd class="col-7">{{ ucfirst($ticket->status) }}</dd>
                <dt class="col-5 text-secondary fw-normal">Department</dt><dd class="col-7">{{ $ticket->department->name }}</dd>
                <dt class="col-5 text-secondary fw-normal">Help topic</dt><dd class="col-7">{{ $ticket->topic->name }}</dd>
                <dt class="col-5 text-secondary fw-normal">Handled by</dt><dd class="col-7">{{ $ticket->assignee?->name ?? 'Waiting for an agent' }}</dd>
                <dt class="col-5 text-secondary fw-normal">Opened</dt><dd class="col-7 mb-0">{{ $ticket->created_at->format('M j, Y H:i') }}</dd>
            </dl>
        </div></div>
        @if ($ticket->values->isNotEmpty() || $ticket->attachments->whereNull('entry_id')->isNotEmpty())
            <div class="card"><div class="card-body">
                <h2 class="h6">Your details</h2>
                <dl class="row mb-0 small">
                    @foreach ($ticket->values as $v)<dt class="col-5 text-secondary fw-normal">{{ $v->label }}</dt><dd class="col-7">{{ $v->value }}</dd>@endforeach
                </dl>
                @include('partials.attachments', ['items' => $ticket->attachments->whereNull('entry_id')])
            </div></div>
        @endif
    </div>
</div>
@endsection
