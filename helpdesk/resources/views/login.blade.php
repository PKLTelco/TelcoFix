@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="narrow">
    <form class="card form" method="POST" action="{{ url('/login') }}">
        @csrf
        <h1 style="font-size:22px">Sign in</h1>
        <p class="mut" style="margin:0">Internal ticketing. Accounts are created by an administrator or an agent. If you cannot sign in, ask them for access.</p>
        <div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        @include('partials.error')
        <button class="btn" type="submit">Sign in</button>
    </form>
</div>
@endsection
