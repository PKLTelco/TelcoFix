@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="wrap"><div class="main">
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

    {{-- ===== SLA plans ===== --}}
    <h1 style="font-size:22px">SLA plans</h1>
    <p class="mut" style="margin:0">An SLA plan is the number of hours a ticket may stay open before it counts as overdue. A plan can count every hour of the day, or only business hours (set below). A new ticket uses its help topic's plan, else its department's plan, else the default plan.</p>
    <div class="card np scroll">
        <table>
            <thead><tr><th>Plan</th><th>Hours</th><th>Counts</th><th></th></tr></thead>
            <tbody>
            @foreach ($plans as $p)
                <tr>
                    <td>{{ $p->name }} @if ($p->is_default)<span class="pill">Default</span>@endif</td>
                    <td>{{ $p->grace_hours }}</td>
                    <td>{{ $p->use_business_hours ? 'Business hours only' : 'Every hour' }}</td>
                    <td><div class="row">
                        <form method="POST" action="{{ route('settings.sla.toggle', $p) }}">@csrf @method('PUT')<button class="btn alt small" type="submit">{{ $p->use_business_hours ? 'Count every hour' : 'Count business hours' }}</button></form>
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
        <label class="inline"><input type="checkbox" name="use_business_hours" value="1"> Count business hours only</label>
        <label class="inline"><input type="checkbox" name="is_default" value="1"> Make this the default plan</label>
        <div><button class="btn" type="submit">Add SLA plan</button></div>
    </form>

    {{-- ===== Business hours ===== --}}
    <h1 style="font-size:22px;margin-top:16px">Business hours</h1>
    <p class="mut" style="margin:0">SLA plans set to "business hours only" count just the time below, and skip closed days and holidays. Times use the server time zone ({{ config('app.timezone') }}). Tickets that already exist keep their due time.</p>
    <form class="card form" method="POST" action="{{ route('settings.hours.update') }}">
        @csrf @method('PUT')
        <div class="scroll">
            <table>
                <thead><tr><th>Day</th><th>Open</th><th>Opens</th><th>Closes</th></tr></thead>
                <tbody>
                @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                    @php $row = $hours[$d] ?? null; @endphp
                    <tr>
                        <td>{{ \App\Models\BusinessHour::DAYS[$d] }}</td>
                        <td><label class="inline"><input type="checkbox" name="days[{{ $d }}][is_open]" value="1" @checked($row?->is_open)> Open</label></td>
                        <td><input type="time" name="days[{{ $d }}][opens_at]" value="{{ substr((string) $row?->opens_at, 0, 5) }}" aria-label="{{ \App\Models\BusinessHour::DAYS[$d] }} opens" style="width:140px;min-height:36px"></td>
                        <td><input type="time" name="days[{{ $d }}][closes_at]" value="{{ substr((string) $row?->closes_at, 0, 5) }}" aria-label="{{ \App\Models\BusinessHour::DAYS[$d] }} closes" style="width:140px;min-height:36px"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($errors->has('hours'))<div class="err" role="alert">{{ $errors->first('hours') }}</div>@endif
        <div><button class="btn" type="submit">Save business hours</button></div>
    </form>

    <div class="card">
        <b>Holidays and closed days</b>
        <ul class="plain">
            @forelse ($holidays as $h)
                <li>
                    <span>{{ \Illuminate\Support\Carbon::parse($h->date)->format('D, M j, Y') }} &middot; {{ $h->name }}</span>
                    <form method="POST" action="{{ route('settings.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove</button></form>
                </li>
            @empty
                <li class="mut">No holidays added.</li>
            @endforelse
        </ul>
        <form class="row" method="POST" action="{{ route('settings.holidays.store') }}" style="margin-top:12px;align-items:flex-end">
            @csrf
            <div><label for="hdate">Date</label><input id="hdate" name="date" type="date" required style="width:180px"></div>
            <div class="grow"><label for="hname">Name</label><input id="hname" name="name" required></div>
            <button class="btn" type="submit">Add holiday</button>
        </form>
    </div>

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
    @if (! $errors->has('delete') && ! $errors->has('hours')) @include('partials.error') @endif
</div></div>
@endsection
