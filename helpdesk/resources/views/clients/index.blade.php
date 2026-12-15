@extends('layouts.app')
@section('title', 'Clients')
@section('content')
<div class="wrap"><div class="main">
    <h1 style="font-size:22px">Clients</h1>
    <p class="mut" style="margin:0">Clients cannot register themselves. Create their account here, then give them their email and the temporary password. Each client gets a permanent client ID.</p>

    <div class="card np">
        <form class="row" method="GET" action="{{ route('clients.index') }}" style="padding:14px">
            <input class="grow" style="min-width:200px" name="q" value="{{ $term }}" aria-label="Search clients" placeholder="Search by name, email or client ID">
            <button class="btn alt" type="submit">Search</button>
        </form>
        <div class="scroll">
            <table>
                <thead><tr><th>Client ID</th><th>Name</th><th>Email</th><th>Tickets</th><th>Created</th><th>Set a new password</th></tr></thead>
                <tbody>
                @forelse ($clients as $c)
                    <tr>
                        <td><span class="pill">{{ $c->client_number }}</span></td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $c->email }}</td>
                        <td>{{ $c->tickets_count }}</td>
                        <td class="mut">{{ $c->created_at->format('M j, Y') }}</td>
                        <td>
                            <form class="row" method="POST" action="{{ route('clients.password', $c) }}">
                                @csrf @method('PUT')
                                <input name="password" type="password" minlength="8" placeholder="8+ characters" aria-label="New password for {{ $c->name }}" style="width:170px;min-height:36px" required autocomplete="new-password">
                                <button class="btn alt small" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="mut">No clients found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <form class="card form" method="POST" action="{{ route('clients.store') }}">
        @csrf
        <h2 style="font-size:18px">Add a client</h2>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required></div>
            <div class="grow"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
        </div>
        <div><label for="password">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        @include('partials.error')
        <div><button class="btn" type="submit">Create client account</button></div>
    </form>
</div></div>
@endsection
