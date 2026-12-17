@extends('layouts.app')
@section('title', 'Help topics')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <h1 class="h4">Help topics</h1>
    <p class="text-secondary">Clients choose a help topic when they open a ticket. The topic decides the department the ticket goes to, and which form fields the client sees: fields for all topics, plus the department's fields, plus the topic's own.</p>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    <form class="card mb-4" method="POST" action="{{ route('settings.topics.store') }}">
        @csrf
        <div class="card-body">
            <h2 class="h6 mb-3">Add a help topic</h2>
            <div class="row g-3 align-items-end">
                <div class="col-md-4"><label for="tname" class="form-label">Name</label><input id="tname" name="name" class="form-control" required></div>
                <div class="col-md-3"><label for="tdept" class="form-label">Department</label>
                    <select id="tdept" name="department_id" class="form-select" required>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected($deptId == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label for="tplan" class="form-label">SLA plan</label>
                    <select id="tplan" name="sla_plan_id" class="form-select"><option value="">Department's plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Add</button></div>
            </div>
            @if (! $errors->has('delete')) <div class="mt-3">@include('partials.error')</div> @endif
        </div>
    </form>

    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <label for="filter" class="mb-0">Show topics of</label>
        <select id="filter" class="form-select w-auto" onchange="window.location.href = this.value">
            <option value="{{ route('settings.topics.index') }}">All departments</option>
            @foreach ($departments as $d)
                <option value="{{ route('settings.topics.index', ['department' => $d->id]) }}" @selected($deptId == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        <span class="text-secondary">{{ $topics->count() }} {{ $topics->count() === 1 ? 'topic' : 'topics' }}</span>
    </div>

    @forelse ($topics as $t)
        @php $fieldTotal = $allCount + ($deptCounts[$t->department_id] ?? 0) + ($topicCounts[$t->id] ?? 0); @endphp
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex gap-2 align-items-end flex-wrap">
                <form class="row g-3 align-items-end flex-grow-1" method="POST" action="{{ route('settings.topics.update', $t) }}">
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
                </form>
                <form method="POST" action="{{ route('settings.topics.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-outline-secondary" type="submit">Remove</button></form>
            </div>
            <div class="text-secondary small mt-3">
                {{ $t->tickets_count }} {{ $t->tickets_count === 1 ? 'ticket' : 'tickets' }} &middot;
                the form has <strong>{{ $fieldTotal }}</strong> {{ $fieldTotal === 1 ? 'field' : 'fields' }} &middot;
                <a href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">Edit this topic's form</a>
            </div>
        </div></div>
    @empty
        <div class="card"><div class="card-body text-secondary">No help topics here yet. Add one above.</div></div>
    @endforelse
</div>
@endsection
