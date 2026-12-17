@extends('layouts.app')
@section('title', 'KB categories')
@section('content')
<div class="small text-secondary mb-2"><a href="{{ route('kb.index') }}">Knowledgebase</a> /</div>
<h1 class="h4">Categories</h1>
<p class="text-secondary">Categories group the articles on the knowledgebase page. Deleting a category keeps its articles and moves them to "Other articles".</p>

<form class="card mb-4" method="POST" action="{{ route('kb.categories.store') }}">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-3">Add a category</h2>
        <div class="row g-3 align-items-end">
            <div class="col-md-4"><label for="cname" class="form-label">Name</label><input id="cname" name="name" class="form-control" required></div>
            <div class="col-md-5"><label for="cdesc" class="form-label">Description <span class="text-secondary fw-normal">(optional)</span></label><input id="cdesc" name="description" class="form-control"></div>
            <div class="col-6 col-md-1"><label for="csort" class="form-label">Sort</label><input id="csort" name="sort_order" type="number" min="0" max="999" value="0" class="form-control"></div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100" type="submit">Add</button></div>
        </div>
        @include('partials.error')
    </div>
</form>

@forelse ($categories as $c)
    <div class="card mb-3"><div class="card-body">
        <div class="d-flex gap-2 align-items-end flex-wrap">
            <form class="row g-3 align-items-end flex-grow-1" method="POST" action="{{ route('kb.categories.update', $c) }}">
                @csrf @method('PUT')
                <div class="col-md-4"><label for="n{{ $c->id }}" class="form-label">Name</label><input id="n{{ $c->id }}" name="name" class="form-control" value="{{ $c->name }}" required></div>
                <div class="col-md-5"><label for="d{{ $c->id }}" class="form-label">Description</label><input id="d{{ $c->id }}" name="description" class="form-control" value="{{ $c->description }}"></div>
                <div class="col-6 col-md-1"><label for="s{{ $c->id }}" class="form-label">Sort</label><input id="s{{ $c->id }}" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ $c->sort_order }}"></div>
                <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Save</button></div>
            </form>
            <form method="POST" action="{{ route('kb.categories.destroy', $c) }}" onsubmit="return confirm('Delete this category? Its articles are kept.')">@csrf @method('DELETE')<button class="btn btn-outline-secondary" type="submit">Delete</button></form>
        </div>
        <div class="text-secondary small mt-2">{{ $c->articles_count }} {{ $c->articles_count === 1 ? 'article' : 'articles' }}</div>
    </div></div>
@empty
    <div class="card"><div class="card-body text-secondary">No categories yet. Add one above.</div></div>
@endforelse
@endsection
