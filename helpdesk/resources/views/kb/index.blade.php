@extends('layouts.app')
@section('title', 'Knowledgebase')
@section('content')
@php
    $staff = auth()->check() && (auth()->check() && auth()->user()->isStaff());
    $byCategory = $articles->groupBy('kb_category_id');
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

<form class="input-group hd-wrap mb-4" method="GET" action="{{ route('kb.index') }}">
    <input class="form-control" name="q" value="{{ $term }}" aria-label="Search the knowledgebase" placeholder="Search articles">
    <button class="btn btn-outline-primary" type="submit">Search</button>
    @if ($term !== '')<a class="btn btn-outline-secondary" href="{{ route('kb.index') }}">Clear</a>@endif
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
@else
    <div class="row g-3">
        @foreach ($categories as $c)
            @php $list = $byCategory->get($c->id, collect()); @endphp
            @if ($list->isNotEmpty() || $staff)
                <div class="col-lg-6"><div class="card h-100">
                    <div class="card-header bg-transparent"><strong>{{ $c->name }}</strong>@if ($c->description)<div class="text-secondary small">{{ $c->description }}</div>@endif</div>
                    <div class="list-group list-group-flush">
                        @forelse ($list as $a)
                            @include('kb._row', ['a' => $a])
                        @empty
                            <div class="list-group-item text-secondary small">No articles yet.</div>
                        @endforelse
                    </div>
                </div></div>
            @endif
        @endforeach

        @php $loose = $byCategory->get(null, collect()); @endphp
        @if ($loose->isNotEmpty())
            <div class="col-lg-6"><div class="card h-100">
                <div class="card-header bg-transparent"><strong>Other articles</strong></div>
                <div class="list-group list-group-flush">@foreach ($loose as $a) @include('kb._row', ['a' => $a]) @endforeach</div>
            </div></div>
        @endif

        @if ($articles->isEmpty())
            <div class="col-12"><div class="card"><div class="card-body text-secondary">
                There are no articles yet.@if ($staff) <a href="{{ route('kb.create') }}">Write the first one</a>.@endif
            </div></div></div>
        @endif
    </div>
@endif
@endsection
