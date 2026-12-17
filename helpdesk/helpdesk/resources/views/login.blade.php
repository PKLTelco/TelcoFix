@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5 col-xl-4">
        <form class="card shadow-sm" method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="card-body p-4">
                <h1 class="h4 mb-1">Sign in</h1>
                <p class="text-secondary">Internal ticketing. Accounts are created by an administrator or an agent. If you cannot sign in, ask them for access.</p>
                <div class="mb-3"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
                <div class="mb-3"><label for="password" class="form-label">Password</label><input id="password" name="password" type="password" class="form-control" required autocomplete="current-password"></div>
                @include('partials.error')
                <button class="btn btn-primary w-100 mt-3" type="submit">Sign in</button>
            </div>
        </form>
    </div>
</div>
@endsection
