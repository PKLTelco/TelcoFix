@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body">
            <div class="small text-secondary"><a href="{{ route('tickets.index') }}">Tickets</a> / #{{ $ticket->id }}</div>
            <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                <h1 class="h4 mb-0">{{ $ticket->subject }}</h1>
                <div class="d-flex gap-2 flex-shrink-0"><x-priority :value="$ticket->priority" /><x-status :value="$ticket->displayStatus()" /></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="assignee_id" value="{{ $ticket->assignee_id == auth()->id() ? '' : auth()->id() }}">
                    <button class="btn btn-outline-secondary" type="submit">{{ $ticket->assignee_id == auth()->id() ? 'Unassign' : 'Assign to me' }}</button>
                </form>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $ticket->status === 'closed' ? 'open' : 'closed' }}">
                    <button class="btn btn-outline-secondary" type="submit">{{ $ticket->status === 'closed' ? 'Reopen' : 'Close ticket' }}</button>
                </form>
            </div>
            @if ($errors->has('assignee_id'))<div class="alert alert-danger py-2 mt-3 mb-0" role="alert">{{ $errors->first('assignee_id') }}</div>@endif
        </div></div>

        @if ($ticket->mergedInto)
            <div class="alert alert-info">This ticket was merged into <a href="{{ route('tickets.show', $ticket->mergedInto) }}">#{{ $ticket->mergedInto->id }}</a>. Its messages are in that ticket, so continue there.</div>
        @endif

        @if ($index->count() > 5)
<div class="card mb-3"><div class="card-body py-2"><details><summary class="fw-semibold">Jump to a message ({{ $index->count() }})</summary>
<ul class="list-unstyled small mt-2 mb-0" style="max-height:280px;overflow-y:auto">
@foreach ($index as $i)<li class="mb-1"><a href="{{ request()->fullUrlWithQuery(['page' => $i['page']]) }}#entry-{{ $i['id'] }}">Page {{ $i['page'] }} &middot; {{ $i['author'] }}: {{ $i['preview'] }}</a></li>@endforeach
</ul></details></div></div>
@endif
@foreach ($entries as $e)
<div id="entry-{{ $e->id }}" style="scroll-margin-top:90px">
            <div @class(['card', 'mb-3', 'border-warning bg-warning-subtle' => $e->type === 'note'])><div class="card-body">
                <div class="d-flex justify-content-between">
                    <strong>{{ match ($e->type) { 'reply' => 'Reply · '.$e->author, 'note' => 'Internal note · '.$e->author, default => $e->author } }}</strong>
                    <span class="text-secondary small">{{ $e->created_at->diffForHumans() }}</span>
                </div>
                <p class="pre-wrap mt-2 mb-0">{{ $e->body }}</p>
                @include('partials.attachments', ['items' => $e->attachments])
            </div></div>
        </div>
@endforeach
@if ($entries->hasPages())<div class="d-flex justify-content-center mb-3">{{ $entries->links() }}</div>@endif

        @unless ($ticket->mergedInto)
        <form class="card" method="POST" action="{{ route('tickets.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @if ($canned->isNotEmpty())
                    <div class="mb-3">
                        <label for="canned" class="form-label">Insert a canned reply</label>
                        <select id="canned" class="form-select">
                            <option value="">Choose...</option>
                            @foreach ($canned as $c)<option value="{{ $c->id }}" data-body="{{ $c->renderFor($ticket, auth()->user()) }}">{{ $c->title }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="mb-3"><label for="body" class="form-label">Response</label><textarea id="body" name="body" rows="6" class="form-control" required>{{ old('body') }}</textarea></div>
                <div class="mb-3"><label for="attachment" class="form-label">Attach a file <span class="text-secondary fw-normal">(optional)</span></label><input id="attachment" type="file" name="attachment" class="form-control"></div>
                @if (! $errors->has('assignee_id')) @include('partials.error') @endif
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit" name="type" value="reply">Post reply</button>
                    <button class="btn btn-outline-secondary" type="submit" name="type" value="note">Add internal note</button>
                </div>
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
                @if ($ticket->mergedTickets->isNotEmpty())
                    <dt class="col-5 text-secondary fw-normal">Merged in</dt><dd class="col-7">@foreach ($ticket->mergedTickets as $m)<a href="{{ route('tickets.show', $m) }}">#{{ $m->id }}</a>@unless ($loop->last), @endunless @endforeach</dd>
                @endif
                <dt class="col-5 text-secondary fw-normal">Priority</dt><dd class="col-7">{{ ucfirst($ticket->priority) }}</dd>
                <dt class="col-5 text-secondary fw-normal">Assigned</dt><dd class="col-7">{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                <dt class="col-5 text-secondary fw-normal">SLA plan</dt><dd class="col-7">{{ $ticket->slaPlan ? $ticket->slaPlan->name.' ('.$ticket->slaPlan->grace_hours.'h'.($ticket->slaPlan->use_business_hours ? ', business hours' : '').')' : 'None' }}</dd>
                <dt class="col-5 text-secondary fw-normal">First reply</dt><dd class="col-7">{{ $ticket->first_response_at ? $ticket->first_response_at->diffForHumans($ticket->created_at, ['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]).' after opening' : 'Not yet' }}</dd>
                <dt class="col-5 text-secondary fw-normal">Due</dt>
                <dd @class(['col-7', 'mb-0', 'text-danger fw-semibold' => $ticket->isOverdue()])>{{ $ticket->due_at?->format('M j, H:i') ?? '-' }}@if ($ticket->due_at)<div class="text-secondary fw-normal">{{ $ticket->due_at->diffForHumans() }}</div>@endif</dd>
            </dl>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h2 class="h6">Client</h2>
            <div>{{ $ticket->client->name }} <span class="badge bg-primary-subtle text-primary-emphasis">{{ $ticket->client->client_number }}</span></div>
            <div class="text-secondary small">{{ $ticket->client->email }}</div>
            @if ($ticket->client->organization)<div class="small mt-1">Organization: <a href="{{ route('organizations.show', $ticket->client->organization) }}">{{ $ticket->client->organization->name }}</a></div>@endif
        </div></div>

        @if ($ticket->values->isNotEmpty() || $ticket->attachments->whereNull('entry_id')->isNotEmpty())
            <div class="card mb-3"><div class="card-body">
                <h2 class="h6">Submitted details</h2>
                <dl class="row mb-0 small">
                    @foreach ($ticket->values as $v)<dt class="col-5 text-secondary fw-normal">{{ $v->label }}</dt><dd class="col-7">{{ $v->value }}</dd>@endforeach
                </dl>
                @include('partials.attachments', ['items' => $ticket->attachments->whereNull('entry_id')])
            </div></div>
        @endif

        <form class="card" method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="assignee_id" class="form-label">Assign to</label>
                <select id="assignee_id" name="assignee_id" class="form-select">
                    <option value="">Unassigned</option>
                    @foreach ($assignable as $s)
                        <option value="{{ $s->id }}" @selected($ticket->assignee_id == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Admins and agents of the {{ $ticket->department->name }} department.</div>
                <button class="btn btn-outline-secondary mt-3" type="submit">Save assignment</button>
            </div>
        </form>

        <form class="card mb-3" method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="priority" class="form-label">Priority</label>
                <select id="priority" name="priority" class="form-select">
                    @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)<option value="{{ $key }}" @selected($ticket->priority === $key)>{{ $label }}</option>@endforeach
                </select>
                <button class="btn btn-outline-secondary mt-3" type="submit">Save priority</button>
            </div>
        </form>

        <form class="card mb-3" method="POST" action="{{ route('tickets.update', $ticket) }}" onsubmit="return confirm('Transfer this ticket? It will be given to the least busy agent of the new department.')">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="department_id" class="form-label">Transfer to department</label>
                <select id="department_id" name="department_id" class="form-select">
                    @foreach ($departments as $d)<option value="{{ $d->id }}" @selected($ticket->department_id == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                <div class="form-text">The least busy agent of that department takes the ticket.</div>
                <button class="btn btn-outline-secondary mt-3" type="submit">Transfer</button>
            </div>
        </form>

        @unless ($ticket->mergedInto)
            <form class="card mb-3" method="POST" action="{{ route('tickets.merge', $ticket) }}" onsubmit="return confirm('Merge this ticket into the other one? This ticket will be closed and its messages move to the other ticket.')">
                @csrf
                <div class="card-body">
                    <label for="target_id" class="form-label">Merge into ticket</label>
                    <input id="target_id" name="target_id" type="number" min="1" class="form-control" placeholder="Ticket number" value="{{ old('target_id') }}" required>
                    <div class="form-text">For duplicates. Both tickets must be from the same client. This ticket is closed and its messages move to the other one.</div>
                    @error('target_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-secondary mt-3" type="submit">Merge</button>
                </div>
            </form>
        @endunless

        @if ($ticket->rating)
            <div class="card mb-3"><div class="card-body">
                <h2 class="h6">Client feedback</h2>
                <div class="fs-5" aria-label="{{ $ticket->rating }} out of 5">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $ticket->rating ? 'text-warning' : 'text-body-tertiary' }}">&#9733;</span>@endfor <span class="fs-6 text-secondary">{{ $ticket->rating }}/5</span></div>
                @if ($ticket->rating_comment)<p class="pre-wrap small mb-0 mt-1">{{ $ticket->rating_comment }}</p>@endif
            </div></div>
        @endif

        <div class="card"><div class="card-body">
            <h2 class="h6">Activity</h2>
            <ul class="list-unstyled small mb-0">
                @forelse ($ticket->events as $e)
                    <li class="mb-2">{{ $e->detail }}
                        <div class="text-secondary">{{ $e->user?->name ?? 'System' }} &middot; {{ $e->created_at->diffForHumans() }}</div></li>
                @empty
                    <li class="text-secondary">No activity recorded yet.</li>
                @endforelse
            </ul>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Insert a canned reply. Choosing another one replaces the text inserted last time instead of adding to it.
    (function () {
        var pick = document.getElementById('canned'), box = document.getElementById('body');
        if (!pick) return;
        var inserted = '';
        pick.addEventListener('change', function () {
            var text = pick.options[pick.selectedIndex].getAttribute('data-body');
            pick.selectedIndex = 0;
            if (!text) return;
            var current = box.value;
            if (inserted && current.indexOf(inserted) !== -1) {
                current = current.replace(inserted, '');
            }
            current = current.replace(/\n{3,}/g, '\n\n').trim();
            box.value = current ? current + '\n\n' + text : text;
            inserted = text;
            box.focus();
        });
    })();
</script>
@endpush
