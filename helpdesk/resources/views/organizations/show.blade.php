@extends('layouts.app')
@section('title', $organization->name)
@section('content')
<div class="small text-secondary mb-2"><a href="{{ route('organizations.index') }}">Organizations</a> /</div>
<div class="row g-4">
    <div class="col-lg-8">
        <h1 class="h4">{{ $organization->name }}</h1>
        @if ($organization->description)<p class="text-secondary">{{ $organization->description }}</p>@endif

        <div class="card mb-4">
            <div class="card-header bg-transparent"><strong>Tickets</strong> <span class="text-secondary small">({{ $tickets->count() }} you can see)</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Ticket</th><th>Subject</th><th>Client</th><th>Status</th><th>Assigned</th></tr></thead>
                    <tbody>
                    @forelse ($tickets as $t)
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}">#{{ $t->id }}</a></td>
                            <td>{{ $t->subject }}</td>
                            <td>{{ $t->client->name }}</td>
                            <td><x-status :value="$t->displayStatus()" /></td>
                            <td>{{ $t->assignee?->name ?? 'Unassigned' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No tickets from this organization.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6"><div class="card h-100">
                <div class="card-header bg-transparent"><strong>Clients</strong> ({{ $clients->count() }})</div>
                <ul class="list-group list-group-flush">
                    @forelse ($clients as $c)
                        <li class="list-group-item d-flex justify-content-between"><span>{{ $c->name }}<div class="text-secondary small">{{ $c->email }}</div></span><span class="badge bg-primary-subtle text-primary-emphasis align-self-center">{{ $c->client_number }}</span></li>
                    @empty
                        <li class="list-group-item text-secondary">No clients. Set the organization on the <a href="{{ route('clients.index') }}">Clients</a> page.</li>
                    @endforelse
                </ul>
            </div></div>
            <div class="col-md-6"><div class="card h-100">
                <div class="card-header bg-transparent"><strong>Staff in this office</strong> ({{ $staff->count() }})</div>
                <ul class="list-group list-group-flush">
                    @forelse ($staff as $s)
                        <li class="list-group-item">{{ $s->name }} <span class="text-secondary small">({{ $s->role }})</span></li>
                    @empty
                        <li class="list-group-item text-secondary">No staff. An admin sets this on the Users page.</li>
                    @endforelse
                </ul>
            </div></div>
        </div>
    </div>

    <div class="col-lg-4">
        <form class="card mb-3" method="POST" action="{{ route('organizations.update', $organization) }}">
            @csrf @method('PUT')
            <div class="card-body">
                <h2 class="h6">Edit</h2>
                <div class="mb-3"><label for="n" class="form-label">Name</label><input id="n" name="name" class="form-control" value="{{ old('name', $organization->name) }}" required></div>
                <div class="mb-3"><label for="d" class="form-label">Description</label><input id="d" name="description" class="form-control" value="{{ old('description', $organization->description) }}"></div>
                @include('partials.error')
                <button class="btn btn-outline-primary mt-2" type="submit">Save</button>
            </div>
        </form>
        <form class="card" method="POST" action="{{ route('organizations.destroy', $organization) }}" onsubmit="return confirm('Delete this organization? Its clients and staff are kept and will have no organization.')">
            @csrf @method('DELETE')
            <div class="card-body"><button class="btn btn-outline-secondary" type="submit">Delete organization</button></div>
        </form>
    </div>
</div>
@endsection
