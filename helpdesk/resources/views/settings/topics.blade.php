@extends('layouts.app')
@section('title', 'Help topics')
@section('content')
<div class="wrap" style="max-width:1000px"><div class="main">
    @include('partials.settings-tabs')
    <h1 style="font-size:22px">Help topics</h1>
    <p class="mut" style="margin:0">Clients choose a help topic when they open a ticket. The topic decides the department the ticket goes to, and which form fields the client sees: fields for all topics, plus the department's fields, plus the topic's own.</p>
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

    <form class="card form" method="POST" action="{{ route('settings.topics.store') }}">
        @csrf <b>Add a help topic</b>
        <div class="row" style="align-items:flex-end">
            <div class="grow"><label for="tname">Name</label><input id="tname" name="name" required></div>
            <div class="grow"><label for="tdept">Department</label>
                <select id="tdept" name="department_id" required>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected($deptId == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="grow"><label for="tplan">SLA plan</label>
                <select id="tplan" name="sla_plan_id"><option value="">Department's plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <button class="btn" type="submit">Add help topic</button>
        </div>
        @if (! $errors->has('delete')) @include('partials.error') @endif
    </form>

    <div class="row">
        <label for="filter" class="inline">Show topics of</label>
        <select id="filter" style="width:auto" onchange="window.location.href = this.value">
            <option value="{{ route('settings.topics.index') }}">All departments</option>
            @foreach ($departments as $d)
                <option value="{{ route('settings.topics.index', ['department' => $d->id]) }}" @selected($deptId == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        <span class="mut">{{ $topics->count() }} {{ $topics->count() === 1 ? 'topic' : 'topics' }}</span>
    </div>

    @forelse ($topics as $t)
        @php $fieldTotal = $allCount + ($deptCounts[$t->department_id] ?? 0) + ($topicCounts[$t->id] ?? 0); @endphp
        <div class="card">
            <div class="row" style="align-items:flex-end">
                <form class="row grow" method="POST" action="{{ route('settings.topics.update', $t) }}" style="align-items:flex-end;flex-wrap:wrap">
                    @csrf @method('PUT')
                    <div class="grow"><label for="n{{ $t->id }}">Name</label><input id="n{{ $t->id }}" name="name" value="{{ $t->name }}" required></div>
                    <div class="grow"><label for="d{{ $t->id }}">Department</label>
                        <select id="d{{ $t->id }}" name="department_id">@foreach ($departments as $d)<option value="{{ $d->id }}" @selected($t->department_id == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                    <div class="grow"><label for="s{{ $t->id }}">SLA plan</label>
                        <select id="s{{ $t->id }}" name="sla_plan_id">
                            <option value="">Department's plan</option>
                            @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($t->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                        </select></div>
                    <button class="btn alt" type="submit">Save</button>
                </form>
                <form method="POST" action="{{ route('settings.topics.destroy', $t) }}">@csrf @method('DELETE')<button class="btn alt" type="submit">Remove</button></form>
            </div>
            <div class="mut" style="margin-top:10px">
                {{ $t->tickets_count }} {{ $t->tickets_count === 1 ? 'ticket' : 'tickets' }} &middot;
                the form has <b>{{ $fieldTotal }}</b> {{ $fieldTotal === 1 ? 'field' : 'fields' }} &middot;
                <a href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">Edit this topic's form</a>
            </div>
        </div>
    @empty
        <div class="card mut">No help topics here yet. Add one above.</div>
    @endforelse
</div></div>
@endsection
