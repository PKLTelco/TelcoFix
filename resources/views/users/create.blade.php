@extends('layouts.app')
@section('title', 'Add a staff member')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Staff', 'users.index', ['users.index']], ['Add a staff member', 'users.create', ['users.create']]]])
<div class="row justify-content-center"><div class="col-lg-8">
<form class="card" method="POST" action="{{ route('users.store') }}">
    @csrf
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Add a staff member</h1>
        <div class="row g-3">
            <div class="col-md-6"><label for="name" class="form-label">Full name</label><input id="name" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6"><label for="role" class="form-label">Role</label>
                <select id="role" name="role" class="form-select"><option value="agent">Agent</option><option value="admin">Admin</option></select></div>
            <div class="col-md-6"><label for="password" class="form-label">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
            <div class="col-md-6"><label for="organization_id" class="form-label">Office <span class="text-secondary fw-normal">(optional)</span></label>
                <select id="organization_id" name="organization_id" class="form-select"><option value="">None</option>@foreach ($organizations as $o)<option value="{{ $o->id }}" @selected(old('organization_id') == $o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="col-12"><div class="form-label">Departments (for agents)</div>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($departments as $d)
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="nd{{ $d->id }}" name="departments[]" value="{{ $d->id }}"><label class="form-check-label" for="nd{{ $d->id }}">{{ $d->name }}</label></div>
                    @endforeach
                </div></div>
        </div>
        @include('partials.error')
        <button class="btn btn-primary mt-3" type="submit">Add staff member</button>
    </div>
</form>
</div></div>
@endsection
