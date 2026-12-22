@extends('layouts.app')
@section('title', 'My account')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="fw-semibold">{{ auth()->user()->name }}</div>
            <div class="text-secondary">{{ auth()->user()->email }}</div>
            @if (auth()->user()->isClient())<div class="mt-1">Client ID: <span class="badge bg-primary-subtle text-primary-emphasis">{{ auth()->user()->client_number }}</span></div>@endif
        </div></div>
        <form class="card" method="POST" action="{{ route('account.update') }}">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <h1 class="h5 mb-3">Change my password</h1>
                <div class="mb-3"><label for="current_password" class="form-label">Current password</label><input id="current_password" name="current_password" type="password" class="form-control" required autocomplete="current-password"></div>
                <div class="mb-3"><label for="password" class="form-label">New password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
                <div class="mb-3"><label for="password_confirmation" class="form-label">Repeat new password</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password"></div>
                @include('partials.error')
                <button class="btn btn-primary mt-3" type="submit">Change password</button>
            </div>
        </form>
    </div>
</div>
@endsection
