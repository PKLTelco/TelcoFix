@extends('layouts.app')
@section('title', 'Departments')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <h1 class="h4">Departments</h1>
    <p class="text-secondary">A department is a team. Tickets reach a department through its help topics, and are assigned to the agents you tick for that department on the Users page. Each department can also have its own form fields.</p>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    <form class="card mb-4" method="POST" action="{{ route('settings.departments.store') }}">
        @csrf
        <div class="card-body">
            <h2 class="h6 mb-3">Add a department</h2>
            <div class="row g-3 align-items-end">
                <div class="col-md-5"><label for="dname" class="form-label">Name</label><input id="dname" name="name" class="form-control" required></div>
                <div class="col-md-4"><label for="dplan" class="form-label">SLA plan</label>
                    <select id="dplan" name="sla_plan_id" class="form-select"><option value="">Use default</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Add department</button></div>
            </div>
        </div>
    </form>

    @foreach ($departments as $d)
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <h2 class="h5 mb-0">{{ $d->name }} <span class="text-secondary fs-6 fw-normal">({{ $d->tickets_count }} tickets)</span></h2>
                    <div class="text-secondary small">Agents: {{ $d->users->where('role', 'agent')->pluck('name')->join(', ') ?: 'none yet (tick this department for agents on the Users page)' }}</div>
                </div>
                <form method="POST" action="{{ route('settings.departments.destroy', $d) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove department</button></form>
            </div>

            <form class="row g-3 align-items-end mt-1" method="POST" action="{{ route('settings.departments.update', $d) }}">
                @csrf @method('PUT')
                <div class="col-md-5"><label for="dn{{ $d->id }}" class="form-label">Name</label><input id="dn{{ $d->id }}" name="name" class="form-control" value="{{ $d->name }}" required></div>
                <div class="col-md-4"><label for="ds{{ $d->id }}" class="form-label">SLA plan</label>
                    <select id="ds{{ $d->id }}" name="sla_plan_id" class="form-select">
                        <option value="">Use default</option>
                        @foreach ($plans as $p)<option value="{{ $p->id }}" @selected($d->sla_plan_id == $p->id)>{{ $p->name }} ({{ $p->grace_hours }}h)</option>@endforeach
                    </select></div>
                <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit">Save</button></div>
            </form>

            <h3 class="h6 mt-4">Forms</h3>
            <ul class="list-group list-group-flush">
                @php $dn = $deptCounts[$d->id] ?? 0; @endphp
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <span>Department form <span class="text-secondary">(every {{ $d->name }} help topic)</span></span>
                    <span><span class="badge bg-primary-subtle text-primary-emphasis me-2">{{ $dn }} {{ $dn === 1 ? 'field' : 'fields' }}</span><a href="{{ route('settings.forms.show', 'dept-'.$d->id) }}">Edit form</a></span>
                </li>
                @forelse ($d->topics as $t)
                    @php $tn = $topicCounts[$t->id] ?? 0; @endphp
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $t->name }} <span class="text-secondary">(help topic)</span></span>
                        <span><span class="badge bg-primary-subtle text-primary-emphasis me-2">{{ $tn }} {{ $tn === 1 ? 'field' : 'fields' }}</span><a href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">Edit form</a></span>
                    </li>
                @empty
                    <li class="list-group-item text-secondary px-0">No help topics yet, so clients cannot send tickets here. <a href="{{ route('settings.topics.index', ['department' => $d->id]) }}">Add a help topic</a>.</li>
                @endforelse
            </ul>
        </div></div>
    @endforeach

    @if (! $errors->has('delete')) @include('partials.error') @endif
</div>
@endsection
