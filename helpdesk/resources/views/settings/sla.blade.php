@extends('layouts.app')
@section('title', 'SLA plans')
@section('content')
<div class="wrap" style="max-width:1000px"><div class="main">
    @include('partials.settings-tabs')
    <h1 style="font-size:22px">SLA plans</h1>
    <p class="mut" style="margin:0">An SLA plan is the number of hours a ticket may stay open before it counts as overdue. A plan can count every hour of the day, or only business hours (see the Business hours tab). A new ticket uses its help topic's plan, else its department's plan, else the default plan.</p>
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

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
        @if (! $errors->has('delete')) @include('partials.error') @endif
        <div><button class="btn" type="submit">Add SLA plan</button></div>
    </form>
</div></div>
@endsection
