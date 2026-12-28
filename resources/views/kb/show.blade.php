@extends('layouts.app')
@section('title', $article->title)
@section('content')
@php $staff = (auth()->check() && auth()->user()->isStaff()); @endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="small text-secondary mb-2"><a href="{{ route('kb.index') }}">Knowledgebase</a>@if ($article->category) / {{ $article->category->name }}@endif</div>
        <div class="card"><div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <h1 class="h3">{{ $article->title }}</h1>
                @unless ($article->is_published)<span class="badge text-bg-warning">Draft: only staff can see this</span>@endunless
            </div>
            <div class="text-secondary small mb-4">Updated {{ $article->updated_at->diffForHumans() }}@if ($article->author) by {{ $article->author->name }}@endif @if ($staff)&middot; {{ number_format($article->views) }} {{ $article->views === 1 ? 'view' : 'views' }}@endif</div>
            <div class="kb-body">{{ $article->html() }}</div>
            @if ($article->attachments->isNotEmpty())
                <hr class="my-4">
                <h2 class="h6">Attachments</h2>
                <ul class="list-unstyled mb-0">
                    @foreach ($article->attachments as $f)
                        <li class="mb-1"><a class="text-decoration-none" href="{{ route('kb.attachments.download', $f) }}">&#128206; {{ $f->original_name }}</a> <span class="text-secondary small">({{ max(1, round($f->size / 1024)) }} KB)</span></li>
                    @endforeach
                </ul>
            @endif
        </div></div>

        <div class="d-flex flex-wrap gap-2 mt-3">
            @if ($staff)
                <a class="btn btn-outline-primary" href="{{ route('kb.edit', $article) }}">Edit</a>
                <form method="POST" action="{{ route('kb.destroy', $article) }}" onsubmit="return confirm('Delete this article? This cannot be undone.')">
                    @csrf @method('DELETE')<button class="btn btn-outline-secondary" type="submit">Delete</button>
                </form>
            @else
                @if (auth()->check())
                <a class="btn btn-primary" href="{{ route('my.tickets.create') }}">Still need help? Open a ticket</a>
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Still need help? Sign in to open a ticket</a>
            @endif
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        @if ($related->isNotEmpty())
            <div class="card"><div class="card-body">
                <h2 class="h6">More in {{ $article->category?->name }}</h2>
                <ul class="list-unstyled mb-0">
                    @foreach ($related as $r)<li class="mb-1"><a href="{{ route('kb.show', $r) }}">{{ $r->title }}</a></li>@endforeach
                </ul>
            </div></div>
        @endif
    </div>
</div>
@endsection
