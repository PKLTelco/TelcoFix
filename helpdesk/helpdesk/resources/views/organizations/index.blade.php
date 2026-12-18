@extends('layouts.app')
@section('title', 'Organizations')
@section('content')
<h1 class="h4">Organizations</h1>
<p class="text-secondary">An organization is a company or an office. Put clients and staff in one to group them. New tickets prefer an agent from the client's own office, and the ticket list can be filtered by organization.</p>

<form class="card mb-4" method="POST" action="{{ route('organizations.store') }}">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-3">Add an organization</h2>
        <div class="row g-3 align-items-end">
            <div class="col-md-4"><label for="oname" class="form-label">Name</label><input id="oname" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="odesc" class="form-label">Description <span class="text-secondary fw-normal">(optional)</span></label><input id="odesc" name="description" class="form-control" value="{{ old('description') }}"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Add</button></div>
        </div>
        @include('partials.error')
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Description</th><th class="text-end">Clients</th><th class="text-end">Staff</th><th class="text-end">Tickets</th><th></th></tr></thead>
            <tbody>
            @forelse ($organizations as $o)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('organizations.show', $o) }}">{{ $o->name }}</a></td>
                    <td class="text-secondary">{{ $o->description }}</td>
                    <td class="text-end">{{ $o->clients_count }}</td>
                    <td class="text-end">{{ $o->staff_count }}</td>
                    <td class="text-end">{{ $o->tickets_count }}</td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('organizations.show', $o) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-secondary">No organizations yet. Add one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
