@extends('layouts.app')
@section('title', 'Departments')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h4 mb-1">Departments</h1>
            <p class="text-secondary mb-0">Tickets reach a department through its help topics, and go to the agents ticked for it on the Users page.</p>
        </div>
        <div style="min-width:280px">
            <label for="deptPick" class="form-label small text-secondary mb-1">Department</label>
            <select id="deptPick" class="form-select" onchange="if (this.value) window.location.href = this.value">
                @foreach ($departments as $d)
                    <option value="{{ route('settings.departments.index', ['dept' => $d->id]) }}" @selected($selected && $selected->id == $d->id)>{{ $d->name }} ({{ $d->tickets_count }} tickets)</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addDept" aria-expanded="false" aria-controls="addDept">Add a department</button>
        <div class="collapse mt-3" id="addDept">
            <form class="card" method="POST" action="{{ route('settings.departments.store') }}">
                @csrf
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5"><label for="dname" class="form-label">Name</label><input id="dname" name="name" class="form-control" value="{{ old('name') }}" required></div>
                        <div class="col-md-4"><label for="dplan" class="form-label">SLA plan</label>
                            <select id="dplan" name="sla_plan_id" class="form-select"><option value="">Use default</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Add department</button></div>
                    </div>
                    @include('partials.error')
                </div>
            </form>
        </div>
    </div>
    @if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

    @if ($selected)
        @php $d = $selected; @endphp
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="text-break">
                    <h2 class="h5 mb-0">{{ $d->name }} <span class="text-secondary fs-6 fw-normal">({{ $d->tickets_count }} tickets)</span></h2>
                    <div class="text-secondary small">Agents: {{ $d->users->where('role', 'agent')->pluck('name')->join(', ') ?: 'none yet (tick this department for agents on the Users page)' }}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del-{{ 'department'.$d->id }}">Remove department</button>
                @include('partials.delete-warning', [
                    'id' => 'department'.$d->id, 'kind' => 'department', 'name' => $d->name,
                    'action' => route('settings.departments.destroy', $d),
                    'ticketCount' => $d->tickets()->count(), 'childCount' => $d->topics()->count(),
                    'targets' => $departments->where('id', '!=', $d->id)->map(fn ($x) => ['id' => $x->id, 'label' => $x->name])->values()->all(),
                    'extra' => 'Its tickets and help topics keep working under the department you choose. Agents who do not work there lose those tickets.',
                ])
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
                @forelse ($d->topics as $t)
                    @php $tn = $formTotals['topic-'.$t->id] ?? 0; @endphp
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 gap-2">
                        <span class="text-break">{{ $t->name }} <span class="text-secondary">(help topic)</span></span>
                        <span class="text-nowrap"><span class="badge bg-primary-subtle text-primary-emphasis me-2">{{ $tn }} {{ $tn === 1 ? 'field' : 'fields' }}</span><a href="{{ route('settings.forms.index', ['form' => 'topic-'.$t->id]) }}">Edit form</a></span>
                    </li>
                @empty
                    <li class="list-group-item text-secondary px-0">No help topics yet, so clients cannot send tickets here. <a href="{{ route('settings.topics.index', ['department' => $d->id]) }}">Add a help topic</a>.</li>
                @endforelse
            </ul>
        </div></div>
    @else
        <div class="card"><div class="card-body text-secondary">No departments yet. Use "Add a department".</div></div>
    @endif
</div>
@endsection
