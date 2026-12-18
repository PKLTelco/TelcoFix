@extends('layouts.app')
@section('title', 'Users')
@section('content')
<h1 class="h4">Staff</h1>
<p class="text-secondary">New tickets in a department are assigned automatically to the agent of that department who has the fewest open tickets (preferring an agent from the client's own office). Admins can see every department but are not auto-assigned.</p>
@if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

<div class="card mb-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Office</th><th>Departments</th><th></th></tr></thead>
            <tbody>
            @foreach ($staff as $s)
                <tr>
                    <td>{{ $s->name }}</td><td>{{ $s->email }}</td><td>{{ ucfirst($s->role) }}</td>
                    <td>
                        <form class="input-group input-group-sm" style="min-width:200px" method="POST" action="{{ route('users.organization', $s) }}">
                            @csrf @method('PUT')
                            <select class="form-select" name="organization_id" aria-label="Office for {{ $s->name }}">
                                <option value="">None</option>
                                @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected($s->organization_id == $o->id)>{{ $o->name }}</option>@endforeach
                            </select>
                            <button class="btn btn-outline-secondary" type="submit">Save</button>
                        </form>
                    </td>
                    <td>
                        @if ($s->isAdmin())
                            <span class="text-secondary">All departments</span>
                        @else
                            <form method="POST" action="{{ route('users.departments', $s) }}" class="d-flex flex-wrap align-items-center gap-3">
                                @csrf @method('PUT')
                                @foreach ($departments as $d)
                                    <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="u{{ $s->id }}d{{ $d->id }}" name="departments[]" value="{{ $d->id }}" @checked($s->departments->contains('id', $d->id))><label class="form-check-label" for="u{{ $s->id }}d{{ $d->id }}">{{ $d->name }}</label></div>
                                @endforeach
                                <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                            </form>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($s->id != auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $s) }}" onsubmit="return confirm('Remove this staff member? Their assigned tickets become unassigned.')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<form class="card" method="POST" action="{{ route('users.store') }}">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-3">Add a staff member</h2>
        <div class="row g-3">
            <div class="col-md-6"><label for="name" class="form-label">Full name</label><input id="name" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6"><label for="role" class="form-label">Role</label>
                <select id="role" name="role" class="form-select"><option value="agent">Agent</option><option value="admin">Admin</option></select></div>
            <div class="col-md-6"><label for="password" class="form-label">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
            <div class="col-md-6"><label for="organization_id" class="form-label">Office / organization <span class="text-secondary fw-normal">(optional)</span></label>
                <select id="organization_id" name="organization_id" class="form-select"><option value="">None</option>@foreach ($organizations as $o)<option value="{{ $o->id }}" @selected(old('organization_id') == $o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-12"><div class="form-label">Departments (for agents)</div>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($departments as $d)
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="nd{{ $d->id }}" name="departments[]" value="{{ $d->id }}"><label class="form-check-label" for="nd{{ $d->id }}">{{ $d->name }}</label></div>
                    @endforeach
                </div></div>
        </div>
        @if (! $errors->has('delete')) <div class="mt-3">@include('partials.error')</div> @endif
        <button class="btn btn-primary mt-3" type="submit">Add staff member</button>
    </div>
</form>
@endsection
