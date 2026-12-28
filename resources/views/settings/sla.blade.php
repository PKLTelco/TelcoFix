@extends('layouts.app')
@section('title', 'SLA plans')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    @include('partials.section-tabs', ['tabs' => [['SLA plans', 'settings.sla.index', ['settings.sla.index']], ['Add an SLA plan', 'settings.sla.create', ['settings.sla.create']]]])
    <h1 class="h4">SLA plans</h1>
    <p class="text-secondary">An SLA plan is the number of hours a ticket may stay open before it counts as overdue. A plan can count every hour, or only business hours. A new ticket uses its help topic's plan, else its department's plan, else the default plan.</p>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Plan</th><th>Hours</th><th>Counts</th><th></th></tr></thead>
                <tbody>
                @foreach ($plans as $p)
                    <tr>
                        <td>{{ $p->name }} @if ($p->is_default)<span class="badge bg-primary-subtle text-primary-emphasis">Default</span>@endif</td>
                        <td>{{ $p->grace_hours }}</td>
                        <td>{{ $p->use_business_hours ? 'Business hours only' : 'Every hour' }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-2 justify-content-end">
                                <form method="POST" action="{{ route('settings.sla.toggle', $p) }}">@csrf @method('PUT')<button class="btn btn-sm btn-outline-secondary" type="submit">{{ $p->use_business_hours ? 'Count every hour' : 'Count business hours' }}</button></form>
                                @unless ($p->is_default)
                                    <form method="POST" action="{{ route('settings.sla.default', $p) }}">@csrf @method('PUT')<button class="btn btn-sm btn-outline-secondary" type="submit">Make default</button></form>
                                    <form method="POST" action="{{ route('settings.sla.destroy', $p) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove</button></form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
