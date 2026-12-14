@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="wrap"><div class="main">
    <h1 style="font-size:22px">Staff</h1>
    <p class="mut" style="margin:0">New tickets in a department are assigned automatically to the agent of that department who has the fewest open tickets. Admins can see every department but are not auto-assigned.</p>
    @if ($errors->has('delete'))<div class="err" role="alert">{{ $errors->first('delete') }}</div>@endif

    <div class="card np scroll">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Departments</th><th></th></tr></thead>
            <tbody>
            @foreach ($staff as $s)
                <tr>
                    <td>{{ $s->name }}</td><td>{{ $s->email }}</td><td>{{ ucfirst($s->role) }}</td>
                    <td>
                        @if ($s->isAdmin())
                            <span class="mut">All departments</span>
                        @else
                            <form method="POST" action="{{ route('users.departments', $s) }}" class="row">
                                @csrf @method('PUT')
                                <div class="checks">
                                    @foreach ($departments as $d)
                                        <label class="inline"><input type="checkbox" name="departments[]" value="{{ $d->id }}" @checked($s->departments->contains('id', $d->id))> {{ $d->name }}</label>
                                    @endforeach
                                </div>
                                <button class="btn alt small" type="submit">Save</button>
                            </form>
                        @endif
                    </td>
                    <td>
                        @if ($s->id != auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $s) }}" onsubmit="return confirm('Remove this staff member? Their assigned tickets become unassigned.')">
                                @csrf @method('DELETE')<button class="btn alt small" type="submit">Remove</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <form class="card form" method="POST" action="{{ route('users.store') }}">
        @csrf
        <h2 style="font-size:18px">Add a staff member</h2>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required></div>
            <div class="grow"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
        </div>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="role">Role</label>
                <select id="role" name="role"><option value="agent">Agent</option><option value="admin">Admin</option></select></div>
            <div class="grow"><label for="password">Temporary password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        </div>
        <div><label>Departments (for agents)</label>
            <div class="checks">
                @foreach ($departments as $d)
                    <label class="inline"><input type="checkbox" name="departments[]" value="{{ $d->id }}"> {{ $d->name }}</label>
                @endforeach
            </div></div>
        @if (! $errors->has('delete')) @include('partials.error') @endif
        <div><button class="btn" type="submit">Add staff member</button></div>
    </form>

    <h2 style="font-size:20px;margin-top:8px">Clients</h2>
    <div class="card np scroll">
        <table>
            <thead><tr><th>Client ID</th><th>Name</th><th>Email</th><th>Tickets</th><th>Registered</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr><td><span class="pill">{{ $c->client_number }}</span></td><td>{{ $c->name }}</td><td>{{ $c->email }}</td><td>{{ $c->tickets_count }}</td><td class="mut">{{ $c->created_at->format('M j, Y') }}</td></tr>
            @empty
                <tr><td colspan="5" class="mut">No clients have registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div></div>
@endsection
