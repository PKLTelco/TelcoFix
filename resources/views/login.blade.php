@extends('layouts.app')
@section('title', __('app.login.title'))
@section('content')
<div class="row justify-content-center g-4">
    <div class="col-md-8 col-lg-5 col-xl-4">
        <form class="card shadow-sm" method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="card-body p-4">
                <h1 class="h4 mb-1">{{ __('app.login.title') }}</h1>
                <p class="text-secondary">{{ __('app.login.intro') }}</p>
                <div class="mb-3"><label for="email" class="form-label">{{ __('app.login.email') }}</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
                <div class="mb-3"><label for="password" class="form-label">{{ __('app.login.password') }}</label><input id="password" name="password" type="password" class="form-control" required autocomplete="current-password"></div>
                @include('partials.error')
                <button class="btn btn-primary w-100 mt-3" type="submit">{{ __('app.login.submit') }}</button>
            </div>
        </form>
    </div>

    <div class="col-md-8 col-lg-6 col-xl-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 mb-1">{{ __('app.login.kb_title') }}</h2>
                <p class="text-secondary small mb-3">{{ __('app.login.kb_intro') }}</p>
                <form class="input-group mb-3 hd-wrap" method="GET" action="{{ route('kb.index') }}">
                    <input class="form-control" name="q" value="{{ request('q') }}" aria-label="{{ __('app.login.search') }}" placeholder="{{ __('app.login.search_placeholder') }}">
                    <button class="btn btn-outline-primary" type="submit">{{ __('app.login.search') }}</button>
                </form>
                @forelse ($articles as $a)
                    <a class="d-block py-2 border-bottom text-decoration-none" href="{{ route('kb.show', $a) }}">
                        <span class="fw-semibold">{{ $a->title }}</span>
                        <span class="d-block small text-secondary">{{ $a->excerpt(110) }}</span>
                    </a>
                @empty
                    <p class="text-secondary mb-0">{{ __('app.login.no_articles') }}</p>
                @endforelse
                <a class="btn btn-outline-secondary mt-3" href="{{ route('kb.index') }}">{{ __('app.login.browse_all') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
