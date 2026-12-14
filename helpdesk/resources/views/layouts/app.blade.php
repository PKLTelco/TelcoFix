<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', config('app.name'))</title>
<link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}">
</head>
<body>
@php
    $u = auth()->user();
    $can = fn ($access) => $access === 'public' || ($u && match ($access) {
        'client' => $u->isClient(), 'staff' => $u->isStaff(), 'admin' => $u->isAdmin(), default => false,
    });
@endphp
<nav class="top" aria-label="Main">
    <b>{{ config('app.name') }}</b>
    @foreach (config('helpdesk.modules') as $m)
        @if ($can($m['access']))
            <a href="{{ route($m['route']) }}" @class(['on' => request()->routeIs($m['active'])])>{{ $m['label'] }}</a>
        @endif
    @endforeach
    <span class="sp"></span>
    @auth
        <a href="{{ route('account.edit') }}" @class(['on' => request()->routeIs('account.*')])>{{ $u->name }} ({{ $u->isClient() ? $u->client_number : $u->role }})</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="link" type="submit">Sign out</button></form>
    @else
        <a href="{{ route('login') }}">Sign in</a>
        <a href="{{ route('register') }}">Register</a>
    @endauth
</nav>
<main>
    @if (session('success'))
        <div class="wrap" style="padding-bottom:0"><div class="flash main" role="status">{{ session('success') }}</div></div>
    @endif
    @yield('content')
</main>
</body>
</html>
