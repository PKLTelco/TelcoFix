@extends('layouts.app')
@section('title', 'Add a client')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Clients', 'clients.index', ['clients.index']], ['Add a client', 'clients.create', ['clients.create']]]])
<div class="row justify-content-center"><div class="col-lg-8">
    <form class="card" method="POST" action="{{ route('clients.store') }}">
        @csrf
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Add a client</h1>
            <div class="row g-3">
                <div class="col-md-6"><label for="name" class="form-label">Full name</label><input id="name" name="name" class="form-control" value="{{ old('name') }}" required></div>
                <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required></div>
                <div class="col-md-6"><label for="organization_id" class="form-label">Organization <span class="text-secondary fw-normal">(optional)</span></label>
                    <select id="organization_id" name="organization_id" class="form-select"><option value="">None</option>@foreach ($organizations as $o)<option value="{{ $o->id }}" @selected(old('organization_id') == $o->id)>{{ $o->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label for="password" class="form-label">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
            </div>
            @include('partials.error')
            <button class="btn btn-primary mt-3" type="submit">Create client account</button>
        </div>
    </form>
</div></div>
@endsection
