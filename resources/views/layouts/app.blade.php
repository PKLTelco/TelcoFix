<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
<link rel="icon" href="{{ asset(config('helpdesk.brand.favicon')) }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}?v={{ @filemtime(public_path('vendor/bootstrap/bootstrap.min.css')) }}">
<link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}?v={{ @filemtime(public_path('css/helpdesk.css')) }}">
<style>{!! \App\Support\Theme::css() !!}</style>
</head>
<body>
@php
    $u = auth()->user();
    $can = fn ($access) => $u && match ($access) {
        'auth' => true, 'client' => $u->isClient(), 'staff' => $u->isStaff(), 'admin' => $u->isAdmin(), default => false,
    };
    $locale = app()->getLocale();
@endphp
<nav class="navbar navbar-expand-lg hd-navbar" data-bs-theme="dark" aria-label="Main">
    <div class="container-xxl">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="{{ url('/') }}">
            @if (config('helpdesk.brand.logo'))<img src="{{ asset(config('helpdesk.brand.logo')) }}" alt="" height="30" class="me-2">@endif
            {{ config('app.name') }}
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Show or hide the menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto gap-lg-2">
                @auth
                    @foreach (config('helpdesk.modules') as $m)
                        @if ($can($m['access']))
                            <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs(...(array) $m['active'])]) href="{{ route($m['route']) }}" @if (request()->routeIs(...(array) $m['active'])) aria-current="page" @endif>{{ __('app.nav.'.\Illuminate\Support\Str::snake($m['label'])) }}</a></li>
                        @endif
                    @endforeach
                @endauth
            </ul>
            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-2 mt-lg-0">
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('app.nav.language') }}">
                    <a class="btn btn-outline-light {{ $locale === 'en' ? 'active' : '' }}" href="{{ route('language.switch', 'en') }}" hreflang="en">EN</a>
                    <a class="btn btn-outline-light {{ $locale === 'id' ? 'active' : '' }}" href="{{ route('language.switch', 'id') }}" hreflang="id">ID</a>
                </div>
                @auth
                    <a @class(['hd-navlink', 'active' => request()->routeIs('account.*')]) href="{{ route('account.edit') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif>
                        {{ $u->name }} ({{ $u->isClient() ? $u->client_number : $u->role }})
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0"
                          onsubmit="return confirm('{{ __('app.nav.sign_out_confirm') }}')">
                        @csrf
                        <button class="hd-navlink hd-signout" type="submit">{{ __('app.nav.sign_out') }}</button>
                    </form>
                @else
                    <a @class(['hd-navlink', 'active' => request()->routeIs('kb.*')]) href="{{ route('kb.index') }}" @if (request()->routeIs('kb.*')) aria-current="page" @endif>{{ __('app.nav.knowledgebase') }}</a>
                    <a @class(['hd-navlink', 'active' => request()->routeIs('login')]) href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>{{ __('app.nav.sign_in') }}</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="container-xxl py-4">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}?v={{ @filemtime(public_path('vendor/bootstrap/bootstrap.bundle.min.js')) }}"></script>
@stack('scripts')
</body>
</html>
