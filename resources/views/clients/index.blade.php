@extends('layouts.app')
@section('title', 'Clients')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Clients', 'clients.index', ['clients.index']], ['Add a client', 'clients.create', ['clients.create']]]])
<h1 class="h4">Clients</h1>
<p class="text-secondary">Clients cannot register themselves. Staff create their accounts under "Add a client". Each client gets a permanent client ID.</p>

<div class="card">
    <div class="card-body pb-2">
        <form class="input-group hd-wrap" method="GET" action="{{ route('clients.index') }}">
            <input class="form-control" name="q" value="{{ $term }}" aria-label="Search clients" placeholder="Search by name, email or client ID">
            <select class="form-select flex-grow-0 w-auto" name="organization" aria-label="Organization">
                <option value="">Any organization</option>
                @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected($organizationId == $o->id)>{{ $o->name }}</option>@endforeach
            </select>
            <button class="btn btn-outline-primary" type="submit">Search</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Client ID</th><th>Name</th><th>Email</th><th>Organization</th><th>Tickets</th><th>Created</th><th>Set a new password</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $c->client_number }}</span></td>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->email }}</td>
                    <td>
                        <form class="input-group input-group-sm" style="min-width:210px" method="POST" action="{{ route('clients.organization', $c) }}">
                            @csrf @method('PUT')
                            <select class="form-select" name="organization_id" aria-label="Organization for {{ $c->name }}">
                                <option value="">None</option>
                                @foreach ($organizations as $o)<option value="{{ $o->id }}" @selected($c->organization_id == $o->id)>{{ $o->name }}</option>@endforeach
                            </select>
                            <button class="btn btn-outline-secondary" type="submit">Save</button>
                        </form>
                    </td>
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
                <tr><td colspan="7" class="text-secondary">No clients found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
