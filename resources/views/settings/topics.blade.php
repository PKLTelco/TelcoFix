@extends('layouts.app')
@section('title', 'Help topics')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h4 mb-1">Help topics</h1>
            <p class="text-secondary mb-0">A topic decides which department a ticket goes to and which form fields the client sees.</p>
        </div>
        <div style="min-width:300px">
            <label for="topicPick" class="form-label small text-secondary mb-1">Help topic</label>
            <select id="topicPick" class="form-select" onchange="if (this.value) window.location.href = this.value">
                @foreach ($departments as $d)
                    @php $group = $allTopics->where('department_id', $d->id); @endphp
                    @if ($group->isNotEmpty())
                        <optgroup label="{{ $d->name }}">
                            @foreach ($group as $t)
                                <option value="{{ route('settings.topics.index', ['topic' => $t->id]) }}" @selected($selectedTopic && $selectedTopic->id == $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addTopic" aria-expanded="false" aria-controls="addTopic">Add a help topic</button>
        <div class="collapse mt-3" id="addTopic">
            <form class="card" method="POST" action="{{ route('settings.topics.store') }}">
                @csrf
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3"><label for="tname" class="form-label">Name</label><input id="tname" name="name" class="form-control" value="{{ old('name') }}" required></div>
                        <div class="col-md-3"><label for="tdept" class="form-label">Department</label>
                            <select id="tdept" name="department_id" class="form-select" required>@foreach ($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                        <div class="col-md-2"><label for="tplan" class="form-label">SLA plan</label>
                            <select id="tplan" name="sla_plan_id" class="form-select"><option value="">Department's plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                        <div class="col-md-2"><label for="tprio" class="form-label">Default priority</label>
                            <select id="tprio" name="priority" class="form-select" required>@foreach (\App\Models\Ticket::PRIORITIES as $k => $label)<option value="{{ $k }}" @selected($k === 'normal')>{{ $label }}</option>@endforeach</select></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Add</button></div>
                    </div>
                    @include('partials.error')
                </div>
            </form>
        </div>
    </div>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    @if ($selectedTopic)
        @php
            $t = $selectedTopic;
            $fieldTotal = $topicCounts[$t->id] ?? 0;
        @endphp
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div class="text-break">
                    <h2 class="h5 mb-0">{{ $t->name }}</h2>
                    <div class="text-secondary small">{{ $t->department->name }} department</div>
                </div>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del-{{ 'topic'.$t->id }}">Remove</button>
                @include('partials.delete-warning', [
                    'id' => 'topic'.$t->id, 'kind' => 'help topic', 'name' => $t->name,
                    'action' => route('settings.topics.destroy', $t),
                    'ticketCount' => $t->tickets()->count(), 'childCount' => 0,
                    'targets' => $allTopics->where('id', '!=', $t->id)->map(fn ($x) => ['id' => $x->id, 'label' => $x->department->name.' - '.$x->name])->values()->all(),
                    'extra' => 'Its form questions are removed too.',
                ])
            </div>
            <form class="row g-3 align-items-end mt-1" method="POST" action="{{ route('settings.topics.update', $t) }}">
                @csrf @method('PUT')
                <div class="col-md-4"><label for="n{{ $t->id }}" class="form-label">Name</label><input id="n{{ $t->id }}" name="name" class="form-control" value="{{ $t->name }}" required></div>
                <div class="col-md-3"><label for="d{{ $t->id }}" class="form-label">Department</label>
                    <select id="d{{ $t->id }}" name="department_id" class="form-select">@foreach ($departments as $d)<option value="{{ $d->id }}" @selected($t->department_id == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label for="s{{ $t->id }}" class="form-label">SLA plan</label>
                    <select id="s{{ $t->id }}" name="sla_plan_id" class="form-select">
                        <option value="">Department's plan</option>
                        @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($t->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                    </select></div>
                <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Save</button></div>
                <div class="col-md-4"><label for="p{{ $t->id }}" class="form-label">Default priority</label>
                    <select id="p{{ $t->id }}" name="priority" class="form-select" required>@foreach (\App\Models\Ticket::PRIORITIES as $k => $label)<option value="{{ $k }}" @selected($t->priority === $k)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-12 d-flex flex-wrap gap-4">
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="ss{{ $t->id }}" name="show_subject" value="1" @checked($t->show_subject)><label class="form-check-label" for="ss{{ $t->id }}">Ask the client for a subject</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="sm{{ $t->id }}" name="show_message" value="1" @checked($t->show_message)><label class="form-check-label" for="sm{{ $t->id }}">Ask the client for a message</label></div>
                </div>
            </form>
            <div class="text-secondary small mt-3">
                {{ $t->tickets_count }} {{ $t->tickets_count === 1 ? 'ticket' : 'tickets' }} &middot;
                the form has <strong>{{ $fieldTotal }}</strong> {{ $fieldTotal === 1 ? 'field' : 'fields' }} &middot;
                <a href="{{ route('settings.forms.index', ['form' => 'topic-'.$t->id]) }}">Edit this topic's form</a>
            </div>
        </div></div>
    @else
        <div class="card"><div class="card-body text-secondary">No help topics yet. Use "Add a help topic".</div></div>
    @endif
</div>
@endsection
