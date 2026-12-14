@extends('layouts.app')
@section('title', 'My account')
@section('content')
<div class="narrow">
    <div class="card" style="margin-bottom:16px">
        <b>{{ auth()->user()->name }}</b><br>
        <span class="mut">{{ auth()->user()->email }}</span>
        @if (auth()->user()->isClient())<br>Client ID: <span class="pill">{{ auth()->user()->client_number }}</span>@endif
    </div>
    <form class="card form" method="POST" action="{{ route('account.update') }}">
        @csrf @method('PUT')
        <h1 style="font-size:22px">Change my password</h1>
        <div><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
        <div><label for="password">New password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        <div><label for="password_confirmation">Repeat new password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        @include('partials.error')
        <button class="btn" type="submit">Change password</button>
    </form>
</div>
@endsection
