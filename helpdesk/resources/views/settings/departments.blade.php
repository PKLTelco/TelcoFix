@extends('layouts.app')
@section('title', 'Departments')
@section('content')
<div class="wrap" style="max-width:1000px"><div class="main">
    @include('partials.settings-tabs')
    <h1 style="font-size:22px">Departments</h1>
    <p class="mut" style="margin:0">A department is a team. Tickets reach a department through its help topics, and are assigned to the agents you tick for that department on the Users page. Each department can also have its own form fields.</p>
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

    <form class="card form" method="POST" action="{{ route('settings.departments.store') }}">
        @csrf <b>Add a department</b>
        <div class="row" style="align-items:flex-end">
            <div class="grow"><label for="dname">Name</label><input id="dname" name="name" required></div>
            <div class="grow"><label for="dplan">SLA plan</label>
                <select id="dplan" name="sla_plan_id"><option value="">Use default</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <button class="btn" type="submit">Add department</button>
        </div>
    </form>

    @foreach ($departments as $d)
        <div class="card">
            <div class="row sb">
                <b>{{ $d->name }} <span class="mut">({{ $d->tickets_count }} tickets)</span></b>
                <form method="POST" action="{{ route('settings.departments.destroy', $d) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove department</button></form>
            </div>
            <div class="mut" style="margin-top:4px">Agents: {{ $d->users->where('role', 'agent')->pluck('name')->join(', ') ?: 'none yet (tick this department for agents on the Users page)' }}</div>

            <form class="row" method="POST" action="{{ route('settings.departments.update', $d) }}" style="margin-top:12px;align-items:flex-end">
                @csrf @method('PUT')
                <div class="grow"><label for="dn{{ $d->id }}">Name</label><input id="dn{{ $d->id }}" name="name" value="{{ $d->name }}" required></div>
                <div class="grow"><label for="ds{{ $d->id }}">SLA plan</label>
                    <select id="ds{{ $d->id }}" name="sla_plan_id">
                        <option value="">Use default</option>
                        @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($d->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                    </select></div>
                <button class="btn alt" type="submit">Save</button>
            </form>

            <div style="margin-top:14px"><b style="font-size:14px">Forms</b></div>
            <ul class="plain">
                @php $dn = $deptCounts[$d->id] ?? 0; @endphp
                <li>
                    <span>Department form <span class="mut">(every {{ $d->name }} help topic)</span></span>
                    <span><span class="pill">{{ $dn }} {{ $dn === 1 ? 'field' : 'fields' }}</span> <a href="{{ route('settings.forms.show', 'dept-'.$d->id) }}">Edit form</a></span>
                </li>
                @forelse ($d->topics as $t)
                    @php $tn = $topicCounts[$t->id] ?? 0; @endphp
                    <li>
                        <span>{{ $t->name }} <span class="mut">(help topic)</span></span>
                        <span><span class="pill">{{ $tn }} {{ $tn === 1 ? 'field' : 'fields' }}</span> <a href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">Edit form</a></span>
                    </li>
                @empty
                    <li class="mut">No help topics yet, so clients cannot send tickets here. <a href="{{ route('settings.topics.index', ['department' => $d->id]) }}">Add a help topic</a>.</li>
                @endforelse
            </ul>
        </div>
    @endforeach

    @if (! $errors->has('delete')) @include('partials.error') @endif
</div></div>
@endsection
