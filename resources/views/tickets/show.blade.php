@extends('layouts.app')
@section('title', __('staff.tickets.title').' #'.$ticket->id)
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body">
            <div class="small text-secondary"><a href="{{ route('tickets.index') }}">{{ __('staff.tickets.title') }}</a> / #{{ $ticket->id }}</div>
            <div class="d-flex justify-content-between align-items-start gap-2 mt-1">
                <h1 class="h4 mb-0">{{ $ticket->subject }}</h1>
                <div class="d-flex gap-2 flex-shrink-0"><x-priority :value="$ticket->priority" /><x-status :value="$ticket->displayStatus()" /></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="assignee_id" value="{{ $ticket->assignee_id == auth()->id() ? '' : auth()->id() }}">
                    <button class="btn btn-outline-secondary" type="submit">{{ $ticket->assignee_id == auth()->id() ? __('staff.show.unassign') : __('staff.show.assign_me') }}</button>
                </form>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ in_array($ticket->status, ['closed', 'declined']) ? 'open' : 'closed' }}">
                    <button class="btn btn-outline-secondary" type="submit">{{ in_array($ticket->status, ['closed', 'declined']) ? __('staff.show.reopen') : __('staff.show.close_ticket') }}</button>
                </form>
            </div>
            @if ($errors->has('assignee_id'))<div class="alert alert-danger py-2 mt-3 mb-0" role="alert">{{ $errors->first('assignee_id') }}</div>@endif
        </div></div>

        @if ($ticket->mergedInto)
            <div class="alert alert-info">{{ __('staff.show.merged_into') }} <a href="{{ route('tickets.show', $ticket->mergedInto) }}">#{{ $ticket->mergedInto->id }}</a>. {{ __('staff.show.merged_continue') }}</div>
        @endif

        @if ($index->count() > 5)
<div class="card mb-3"><div class="card-body py-2"><details><summary class="fw-semibold">{{ __('staff.show.jump_to', ['count' => $index->count()]) }}</summary>
<ul class="list-unstyled small mt-2 mb-0" style="max-height:280px;overflow-y:auto">
@foreach ($index as $i)<li class="mb-1"><a href="{{ request()->fullUrlWithQuery(['page' => $i['page']]) }}#entry-{{ $i['id'] }}">{{ __('staff.show.page') }} {{ $i['page'] }} &middot; {{ $i['author'] }}: {{ $i['preview'] }}</a></li>@endforeach
</ul></details></div></div>
@endif
@foreach ($entries as $e)
<div id="entry-{{ $e->id }}" style="scroll-margin-top:90px">
            <div @class(['card', 'mb-3', 'border-warning bg-warning-subtle' => $e->type === 'note'])><div class="card-body">
                <div class="d-flex justify-content-between">
                    <strong>{{ match ($e->type) { 'reply' => __('staff.show.reply_prefix').' · '.$e->author, 'note' => __('staff.show.note_prefix').' · '.$e->author, default => $e->author } }}</strong>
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
                        <label for="canned" class="form-label">{{ __('staff.show.canned_insert') }}</label>
                        <select id="canned" class="form-select">
                            <option value="">{{ __('staff.show.choose') }}</option>
                            @foreach ($canned as $c)<option value="{{ $c->id }}" data-body="{{ $c->renderFor($ticket, auth()->user()) }}">{{ $c->title }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="mb-3"><label for="body" class="form-label">{{ __('staff.show.response') }}</label><textarea id="body" name="body" rows="6" class="form-control" required>{{ old('body') }}</textarea></div>
                <div class="mb-3"><label for="attachment" class="form-label">{{ __('staff.show.attach_file') }} <span class="text-secondary fw-normal">{{ __('staff.show.optional') }}</span></label><input id="attachment" type="file" name="attachment" class="form-control"></div>
                @if (! $errors->has('assignee_id')) @include('partials.error') @endif
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit" name="type" value="reply">{{ __('staff.show.post_reply') }}</button>
                    <button class="btn btn-outline-secondary" type="submit" name="type" value="note">{{ __('staff.show.add_note') }}</button>
                </div>
            </div>
        </form>
        @endunless
    </div>

    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <h2 class="h6">{{ __('staff.show.ticket_info') }}</h2>
            <dl class="row mb-0 small">
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.status') }}</dt><dd class="col-7">{{ __('app.status.'.$ticket->status) }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.department') }}</dt><dd class="col-7">{{ $ticket->department->name }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.help_topic') }}</dt><dd class="col-7">{{ $ticket->topic->name }}</dd>
                @if ($ticket->mergedTickets->isNotEmpty())
                    <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.merged_in') }}</dt><dd class="col-7">@foreach ($ticket->mergedTickets as $m)<a href="{{ route('tickets.show', $m) }}">#{{ $m->id }}</a>@unless ($loop->last), @endunless @endforeach</dd>
                @endif
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.priority') }}</dt><dd class="col-7">{{ __('app.priority.'.$ticket->priority) }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.assigned') }}</dt><dd class="col-7">{{ $ticket->assignee?->name ?? __('staff.show.unassigned') }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.sla_plan') }}</dt><dd class="col-7">{{ $ticket->slaPlan ? $ticket->slaPlan->name.' ('.$ticket->slaPlan->grace_hours.'h'.($ticket->slaPlan->use_business_hours ? __('staff.show.business_hours') : '').')' : __('staff.show.none') }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.first_reply') }}</dt><dd class="col-7">{{ $ticket->first_response_at ? $ticket->first_response_at->diffForHumans($ticket->created_at, ['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]).' '.__('staff.show.after_opening') : __('staff.show.not_yet') }}</dd>
                <dt class="col-5 text-secondary fw-normal">{{ __('staff.show.due') }}</dt>
                <dd @class(['col-7', 'mb-0', 'text-danger fw-semibold' => $ticket->isOverdue()])>{{ $ticket->due_at?->format('M j, H:i') ?? '-' }}@if ($ticket->due_at)<div class="text-secondary fw-normal">{{ $ticket->due_at->diffForHumans() }}</div>@endif</dd>
            </dl>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h2 class="h6">{{ __('staff.show.client') }}</h2>
            <div>{{ $ticket->client->name }} <span class="badge bg-primary-subtle text-primary-emphasis">{{ $ticket->client->client_number }}</span></div>
            <div class="text-secondary small">{{ $ticket->client->email }}</div>
            @if ($ticket->client->organization)<div class="small mt-1">{{ __('staff.show.organization') }}: <a href="{{ route('organizations.show', $ticket->client->organization) }}">{{ $ticket->client->organization->name }}</a></div>@endif
        </div></div>

        @if ($ticket->values->isNotEmpty() || $ticket->attachments->whereNull('entry_id')->isNotEmpty())
            <div class="card mb-3"><div class="card-body">
                <h2 class="h6">{{ __('staff.show.submitted_details') }}</h2>
                <dl class="row mb-0 small">
                    @foreach ($ticket->values as $v)<dt class="col-5 text-secondary fw-normal">{{ $v->label }}</dt><dd class="col-7">{{ $v->value }}</dd>@endforeach
                </dl>
                @include('partials.attachments', ['items' => $ticket->attachments->whereNull('entry_id')])
            </div></div>
        @endif

        <form class="card" method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="assignee_id" class="form-label">{{ __('staff.show.assign_to') }}</label>
                <select id="assignee_id" name="assignee_id" class="form-select">
                    <option value="">{{ __('staff.show.unassigned') }}</option>
                    @foreach ($assignable as $s)
                        <option value="{{ $s->id }}" @selected($ticket->assignee_id == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('staff.show.department_hint', ['department' => $ticket->department->name]) }}</div>
                <button class="btn btn-outline-secondary mt-3" type="submit">{{ __('staff.show.save_assignment') }}</button>
            </div>
        </form>

        <form class="card mb-3" method="POST" action="{{ route('tickets.decline', $ticket) }}" onsubmit="return confirm('{{ __('staff.show.confirm_decline') }}')">
            @csrf
            <div class="card-body">
                <label for="reason" class="form-label">{{ __('staff.show.decline_title') }}</label>
                @if ($canned->isNotEmpty())
                    <select id="canned-decline" class="form-select form-select-sm mb-2" aria-label="Insert a canned reason">
                        <option value="">{{ __('staff.show.canned_reason') }}</option>
                        @foreach ($canned as $c)<option value="{{ $c->id }}" data-body="{{ $c->renderFor($ticket, auth()->user()) }}">{{ $c->title }}</option>@endforeach
                    </select>
                @endif
                <textarea id="reason" name="reason" rows="3" class="form-control" placeholder="{{ __('staff.show.reason_placeholder') }}" required>{{ old('reason') }}</textarea>
                <div class="form-text">{{ __('staff.show.decline_hint') }}</div>
                <button class="btn btn-outline-danger mt-3" type="submit">{{ __('staff.show.decline_button') }}</button>
            </div>
        </form>

        <form class="card mb-3" method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="priority" class="form-label">{{ __('staff.show.priority_title') }}</label>
                <select id="priority" name="priority" class="form-select">
                    @foreach (\App\Models\Ticket::PRIORITIES as $key => $label)<option value="{{ $key }}" @selected($ticket->priority === $key)>{{ __('app.priority.'.$key) }}</option>@endforeach
                </select>
                <button class="btn btn-outline-secondary mt-3" type="submit">{{ __('staff.show.save_priority') }}</button>
            </div>
        </form>

        <form class="card mb-3" method="POST" action="{{ route('tickets.update', $ticket) }}" onsubmit="return confirm('{{ __('staff.show.confirm_transfer') }}')">
            @csrf @method('PATCH')
            <div class="card-body">
                <label for="department_id" class="form-label">{{ __('staff.show.transfer_label') }}</label>
                <select id="department_id" name="department_id" class="form-select">
                    @foreach ($departments as $d)<option value="{{ $d->id }}" @selected($ticket->department_id == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                <div class="form-text">{{ __('staff.show.transfer_hint') }}</div>
                <button class="btn btn-outline-secondary mt-3" type="submit">{{ __('staff.show.transfer') }}</button>
            </div>
        </form>

        @unless ($ticket->mergedInto)
            <form class="card mb-3" method="POST" action="{{ route('tickets.merge', $ticket) }}" onsubmit="return confirm('{{ __('staff.show.confirm_merge') }}')">
                @csrf
                <div class="card-body">
                    <label for="target_id" class="form-label">{{ __('staff.show.merge_label') }}</label>
                    <input id="target_id" name="target_id" type="number" min="1" class="form-control" placeholder="{{ __('staff.show.ticket_number') }}" value="{{ old('target_id') }}" required>
                    <div class="form-text">{{ __('staff.show.merge_hint') }}</div>
                    @error('target_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-secondary mt-3" type="submit">{{ __('staff.show.merge') }}</button>
                </div>
            </form>
        @endunless

        @if ($ticket->rating)
            <div class="card mb-3"><div class="card-body">
                <h2 class="h6">{{ __('staff.show.client_feedback') }}</h2>
                <div class="fs-5" aria-label="{{ $ticket->rating }} {{ __('staff.show.out_of_5') }}">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $ticket->rating ? 'text-warning' : 'text-body-tertiary' }}">&#9733;</span>@endfor <span class="fs-6 text-secondary">{{ $ticket->rating }}/5</span></div>
                @if ($ticket->rating_comment)<p class="pre-wrap small mb-0 mt-1">{{ $ticket->rating_comment }}</p>@endif
            </div></div>
        @endif

        <div class="card"><div class="card-body">
            <h2 class="h6">{{ __('staff.show.activity') }}</h2>
            <ul class="list-unstyled small mb-0">
                @forelse ($ticket->events as $e)
                    <li class="mb-2">{{ $e->detail }}
                        <div class="text-secondary">{{ $e->user?->name ?? __('staff.show.system') }} &middot; {{ $e->created_at->diffForHumans() }}</div></li>
                @empty
                    <li class="text-secondary">{{ __('staff.show.no_activity') }}</li>
                @endforelse
            </ul>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Insert a canned reply or reason. Choosing another one replaces the text inserted last time instead of adding to it.
    (function () {
        function bind(pickId, boxId) {
            var pick = document.getElementById(pickId), box = document.getElementById(boxId);
            if (!pick || !box) return;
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
        }
        bind('canned', 'body');
        bind('canned-decline', 'reason');
    })();
</script>
@endpush
