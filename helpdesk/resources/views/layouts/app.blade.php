<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
<link rel="icon" href="{{ asset(config('helpdesk.brand.favicon')) }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}">
<style>{!! \App\Support\Theme::css() !!}</style>
</head>
<body>
@php
    $u = auth()->user();
    $can = fn ($access) => $u && match ($access) {
        'auth' => true, 'client' => $u->isClient(), 'staff' => $u->isStaff(), 'admin' => $u->isAdmin(), default => false,
    };
@endphp
<nav class="navbar navbar-expand-lg hd-navbar" data-bs-theme="dark" aria-label="Main">
    <div class="container-xxl">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="{{ url('/') }}">
            @if (config('helpdesk.brand.logo'))<img src="{{ asset(config('helpdesk.brand.logo')) }}" alt="" height="30" class="me-2">@endif
            {{ config('app.name') }}
        </a>
        @auth
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Show or hide the menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto gap-lg-1">
                    @foreach (config('helpdesk.modules') as $m)
                        @if ($can($m['access']))
                            <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs(...(array) $m['active'])]) href="{{ route($m['route']) }}">{{ $m['label'] }}</a></li>
                        @endif
                    @endforeach
                </ul>
                <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-2 mt-lg-0">
                    <a class="btn btn-sm btn-link text-white text-decoration-none" href="{{ route('account.edit') }}">{{ $u->name }} ({{ $u->isClient() ? $u->client_number : $u->role }})</a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">@csrf<button class="btn btn-sm btn-outline-light" type="submit">Sign out</button></form>
                </div>
            </div>
        @else
            <div class="d-flex gap-2 align-items-center">
                <a class="nav-link text-white px-2" href="{{ route('kb.index') }}">Knowledgebase</a>
                <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Sign in</a>
            </div>
        @endauth
    </div>
</nav>

<main class="container-xxl py-4">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
