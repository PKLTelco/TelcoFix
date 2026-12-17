@extends('layouts.app')
@section('title', 'SLA plans')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <h1 class="h4">SLA plans</h1>
    <p class="text-secondary">An SLA plan is the number of hours a ticket may stay open before it counts as overdue. A plan can count every hour of the day, or only business hours (see the Business hours tab). A new ticket uses its help topic's plan, else its department's plan, else the default plan.</p>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    <div class="card mb-4">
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

    <form class="card" method="POST" action="{{ route('settings.sla.store') }}">
        @csrf
        <div class="card-body">
            <h2 class="h6 mb-3">Add an SLA plan</h2>
            <div class="row g-3">
                <div class="col-md-6"><label for="sla_name" class="form-label">Name</label><input id="sla_name" name="name" class="form-control" required></div>
                <div class="col-md-6"><label for="grace_hours" class="form-label">Hours until due</label><input id="grace_hours" name="grace_hours" type="number" min="1" max="8760" class="form-control" required></div>
                <div class="col-12">
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="use_bh" name="use_business_hours" value="1"><label class="form-check-label" for="use_bh">Count business hours only</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="is_def" name="is_default" value="1"><label class="form-check-label" for="is_def">Make this the default plan</label></div>
                </div>
            </div>
            @if (! $errors->has('delete')) <div class="mt-3">@include('partials.error')</div> @endif
            <button class="btn btn-primary mt-3" type="submit">Add SLA plan</button>
        </div>
    </form>
</div>
@endsection
