@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="wrap"><div class="main">
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

    {{-- ===== SLA plans ===== --}}
    <h1 style="font-size:22px">SLA plans</h1>
    <p class="mut" style="margin:0">An SLA plan is the number of hours a ticket may stay open before it counts as overdue. A new ticket uses its help topic's plan, else its department's plan, else the default plan.</p>
    <div class="card np scroll">
        <table>
            <thead><tr><th>Plan</th><th>Hours</th><th></th></tr></thead>
            <tbody>
            @foreach ($plans as $p)
                <tr>
                    <td>{{ $p->name }} @if ($p->is_default)<span class="pill">Default</span>@endif</td>
                    <td>{{ $p->grace_hours }}</td>
                    <td><div class="row">
                        @unless ($p->is_default)
                            <form method="POST" action="{{ route('settings.sla.default', $p) }}">@csrf @method('PUT')<button class="btn alt small" type="submit">Make default</button></form>
                            <form method="POST" action="{{ route('settings.sla.destroy', $p) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove</button></form>
                        @endunless
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <form class="card form" method="POST" action="{{ route('settings.sla.store') }}">
        @csrf <b>Add an SLA plan</b>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="sla_name">Name</label><input id="sla_name" name="name" required></div>
            <div class="grow"><label for="grace_hours">Hours until due</label><input id="grace_hours" name="grace_hours" type="number" min="1" max="8760" required></div>
        </div>
        <label class="inline"><input type="checkbox" name="is_default" value="1"> Make this the default plan</label>
        <div><button class="btn" type="submit">Add SLA plan</button></div>
    </form>

    {{-- ===== Departments and help topics ===== --}}
    <h1 style="font-size:22px;margin-top:16px">Departments and help topics</h1>
    <p class="mut" style="margin:0">Clients pick a help topic. The topic decides the department. Agents are assigned to departments on the Users page.</p>

    @foreach ($departments as $d)
        <div class="card">
            <div class="row sb">
                <b>{{ $d->name }} <span class="mut">({{ $d->tickets_count }} tickets)</span></b>
                <form method="POST" action="{{ route('settings.departments.destroy', $d) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove department</button></form>
            </div>
            <div class="mut" style="margin-top:4px">Agents: {{ $d->users->where('role', 'agent')->pluck('name')->join(', ') ?: 'none yet' }}</div>
            <form class="row" method="POST" action="{{ route('settings.departments.update', $d) }}" style="margin-top:10px">
                @csrf @method('PUT')
                <label class="inline" for="dsla{{ $d->id }}">SLA plan</label>
                <select id="dsla{{ $d->id }}" name="sla_plan_id" style="width:auto">
                    <option value="">Use default</option>
                    @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($d->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                </select>
                <button class="btn alt small" type="submit">Save</button>
            </form>
            <ul class="plain">
                @forelse ($d->topics as $t)
                    <li>
                        <span>{{ $t->name }}</span>
                        <div class="row">
                            <form class="row" method="POST" action="{{ route('settings.topics.update', $t) }}">
                                @csrf @method('PUT')
                                <select name="sla_plan_id" aria-label="SLA plan for {{ $t->name }}" style="width:auto;min-height:36px">
                                    <option value="">Department's plan</option>
                                    @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($t->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                                </select>
                                <button class="btn alt small" type="submit">Save</button>
                            </form>
                            <form method="POST" action="{{ route('settings.topics.destroy', $t) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove</button></form>
                        </div>
                    </li>
                @empty
                    <li class="mut">No help topics yet.</li>
                @endforelse
            </ul>
        </div>
    @endforeach

    <div class="row" style="align-items:stretch">
        <form class="card form grow" method="POST" action="{{ route('settings.departments.store') }}">
            @csrf <b>Add a department</b>
            <div><label for="dname">Name</label><input id="dname" name="name" required></div>
            <div><label for="dplan">SLA plan</label>
                <select id="dplan" name="sla_plan_id"><option value="">Use default</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <button class="btn" type="submit">Add department</button>
        </form>
        <form class="card form grow" method="POST" action="{{ route('settings.topics.store') }}">
            @csrf <b>Add a help topic</b>
            <div><label for="tname">Name</label><input id="tname" name="name" required></div>
            <div><label for="tdept">Department</label>
                <select id="tdept" name="department_id">@foreach ($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div><label for="tplan">SLA plan</label>
                <select id="tplan" name="sla_plan_id"><option value="">Department's plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <button class="btn" type="submit">Add help topic</button>
        </form>
    </div>
    @if (! $errors->has('delete')) @include('partials.error') @endif
</div></div>
@endsection
