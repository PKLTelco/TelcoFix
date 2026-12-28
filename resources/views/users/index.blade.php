@extends('layouts.app')
@section('title', 'Users')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Staff', 'users.index', ['users.index']], ['Add a staff member', 'users.create', ['users.create']]]])
<h1 class="h4">Staff</h1>
<p class="text-secondary">New tickets in a department go automatically to the agent of that department with the fewest open tickets, preferring an agent from the client's own office.</p>
@if ($errors->has('delete'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('delete') }}</div>@endif

<div class="card">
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
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#dept{{ $s->id }}">
                                Departments ({{ $s->departments->count() }})
                            </button>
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

@foreach ($staff as $s)
    @unless ($s->isAdmin())
        <div class="modal fade" id="dept{{ $s->id }}" tabindex="-1" aria-labelledby="deptLabel{{ $s->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <form class="modal-content" method="POST" action="{{ route('users.departments', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="deptLabel{{ $s->id }}">Departments for {{ $s->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @foreach ($departments as $d)
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="m{{ $s->id }}d{{ $d->id }}" name="departments[]" value="{{ $d->id }}" @checked($s->departments->contains('id', $d->id))><label class="form-check-label text-break" for="m{{ $s->id }}d{{ $d->id }}">{{ $d->name }}</label></div>
                        @endforeach
                        @if ($departments->isEmpty())<p class="text-secondary mb-0">There are no departments yet.</p>@endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save departments</button>
                    </div>
                </form>
            </div>
        </div>
    @endunless
@endforeach
@endsection
