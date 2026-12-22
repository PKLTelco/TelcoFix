@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="row justify-content-center g-4">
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

    <div class="col-md-8 col-lg-6 col-xl-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 mb-1">Can't sign in? Check the knowledgebase</h2>
                <p class="text-secondary small mb-3">Answers to common questions. You do not need to sign in to read them.</p>
                <form class="input-group mb-3 hd-wrap" method="GET" action="{{ route('kb.index') }}">
                    <input class="form-control" name="q" value="{{ request('q') }}" aria-label="Search the knowledgebase" placeholder="For example: password">
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                </form>
                @forelse ($articles as $a)
                    <a class="d-block py-2 border-bottom text-decoration-none" href="{{ route('kb.show', $a) }}">
                        <span class="fw-semibold">{{ $a->title }}</span>
                        <span class="d-block small text-secondary">{{ $a->excerpt(110) }}</span>
                    </a>
                @empty
                    <p class="text-secondary mb-0">No articles yet.</p>
                @endforelse
                <a class="btn btn-outline-secondary mt-3" href="{{ route('kb.index') }}">Browse all articles</a>
            </div>
        </div>
    </div>
</div>
@endsection
