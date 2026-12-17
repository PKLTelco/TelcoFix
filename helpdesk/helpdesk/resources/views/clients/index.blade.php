@extends('layouts.app')
@section('title', 'Clients')
@section('content')
<h1 class="h4">Clients</h1>
<p class="text-secondary">Clients cannot register themselves. Create their account here, then give them their email and the temporary password. Each client gets a permanent client ID.</p>

<div class="card mb-4">
    <div class="card-body pb-2">
        <form class="input-group" method="GET" action="{{ route('clients.index') }}">
            <input class="form-control" name="q" value="{{ $term }}" aria-label="Search clients" placeholder="Search by name, email or client ID">
            <button class="btn btn-outline-primary" type="submit">Search</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Client ID</th><th>Name</th><th>Email</th><th>Tickets</th><th>Created</th><th>Set a new password</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $c->client_number }}</span></td>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->email }}</td>
                    <td>{{ $c->tickets_count }}</td>
                    <td class="text-secondary">{{ $c->created_at->format('M j, Y') }}</td>
                    <td>
                        <form class="input-group input-group-sm" style="min-width:230px" method="POST" action="{{ route('clients.password', $c) }}">
                            @csrf @method('PUT')
                            <input class="form-control" name="password" type="password" minlength="8" placeholder="8+ characters" aria-label="New password for {{ $c->name }}" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-secondary">No clients found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<form class="card" method="POST" action="{{ route('clients.store') }}">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-3">Add a client</h2>
        <div class="row g-3">
            <div class="col-md-6"><label for="name" class="form-label">Full name</label><input id="name" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-12"><label for="password" class="form-label">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
        </div>
        <div class="mt-3">@include('partials.error')</div>
        <button class="btn btn-primary mt-3" type="submit">Create client account</button>
    </div>
</form>
@endsection
