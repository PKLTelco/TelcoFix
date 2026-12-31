@extends('layouts.app')
@section('title', 'Knowledgebase')
@section('content')
@php
    $staff = auth()->check() && auth()->user()->isStaff();
    $byCategory = $articles->groupBy(fn ($a) => $a->kb_category_id ?? 0);
@endphp
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Knowledgebase</h1>
        <span class="text-secondary">Answers to common questions. Search before you open a ticket.</span>
    </div>
    @if ($staff)
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('kb.categories.index') }}">Categories</a>
            <a class="btn btn-primary" href="{{ route('kb.create') }}">New article</a>
        </div>
    @endif
</div>

<form class="row g-2 mb-4" method="GET" action="{{ route('kb.index') }}">
    <div class="col-md-6">
        <input class="form-control" name="q" value="{{ $term }}" aria-label="Search the knowledgebase" placeholder="Search articles">
    </div>
    <div class="col-md-4">
        <select class="form-select" name="category" aria-label="Category" onchange="this.form.submit()">
            <option value="0" @selected($categoryId === 0)>All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
            @endforeach
            <option value="-1" @selected($categoryId === -1)>Other articles</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-primary w-100" type="submit">Search</button>
    </div>
</form>

@if ($term !== '')
    <p class="text-secondary">{{ $articles->count() }} {{ $articles->count() === 1 ? 'result' : 'results' }} for "{{ $term }}"</p>
    <div class="list-group">
        @forelse ($articles as $a)
            @include('kb._row', ['a' => $a])
        @empty
            <div class="list-group-item text-secondary">Nothing found. Try other words, or <a href="{{ auth()->check() && auth()->user()->isClient() ? route('my.tickets.create') : route('kb.index') }}">{{ auth()->check() && auth()->user()->isClient() ? 'open a ticket' : 'clear the search' }}</a>.</div>
        @endforelse
    </div>
@elseif ($articles->isEmpty())
    <div class="card"><div class="card-body text-secondary">
        There are no articles yet.@if ($staff) <a href="{{ route('kb.create') }}">Write the first one</a>.@endif
    </div></div>
@else
    @foreach ($categories as $c)
        @php $list = $byCategory->get($c->id, collect()); @endphp
        @if ($list->isNotEmpty())
            <section class="mb-4">
                <h2 class="h6 text-secondary mb-2">{{ $c->name }}@if ($c->description) <span class="fw-normal">&middot; {{ $c->description }}</span>@endif</h2>
                <div class="list-group">
                    @foreach ($list as $a)
                        @include('kb._row', ['a' => $a])
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
    @php $loose = $byCategory->get(0, collect()); @endphp
    @if ($loose->isNotEmpty())
        <section class="mb-4">
            <h2 class="h6 text-secondary mb-2">Other articles</h2>
            <div class="list-group">
                @foreach ($loose as $a)
                    @include('kb._row', ['a' => $a])
                @endforeach
            </div>
        </section>
    @endif
@endif
@endsection
