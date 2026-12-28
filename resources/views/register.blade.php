@extends('layouts.app')
@section('title', 'Create an account')
@section('content')
<div class="narrow">
    <form class="card form" method="POST" action="{{ url('/register') }}">
        @csrf
        <h1 style="font-size:22px">Create a client account</h1>
        <p class="mut" style="margin:0">You need an account to open tickets. You will get a client ID you can quote when you contact us.</p>
        <div><label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
        <div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
        <div><label for="password">Password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        <div><label for="password_confirmation">Repeat password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        @include('partials.error')
        <button class="btn" type="submit">Create account</button>
        <a href="{{ route('login') }}">Already registered? Sign in</a>
    </form>
</div>
@endsection
