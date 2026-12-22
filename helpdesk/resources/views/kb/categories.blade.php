@extends('layouts.app')
@section('title', 'KB categories')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Categories', 'kb.categories.index', ['kb.categories.index']], ['Add a category', 'kb.categories.create', ['kb.categories.create']]]])
<div class="small text-secondary mb-2"><a href="{{ route('kb.index') }}">Knowledgebase</a> /</div>
<h1 class="h4">Categories</h1>
<p class="text-secondary">Categories group the knowledgebase. Deleting one keeps its articles, which move to "Other articles".</p>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Name</th><th>Description</th><th class="text-end">Sort</th><th class="text-end">Articles</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td class="text-secondary">{{ $c->description }}</td>
                    <td class="text-end">{{ $c->sort_order }}</td>
                    <td class="text-end">{{ $c->articles_count }}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#cat{{ $c->id }}" aria-expanded="false" aria-controls="cat{{ $c->id }}">Edit</button>
                        <form class="d-inline" method="POST" action="{{ route('kb.categories.destroy', $c) }}" onsubmit="return confirm('Delete this category? Its articles are kept.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Delete</button></form>
                    </td>
                </tr>
                <tr class="collapse" id="cat{{ $c->id }}">
                    <td colspan="5" class="bg-body-tertiary">
                        <form class="row g-2 p-2 align-items-end" method="POST" action="{{ route('kb.categories.update', $c) }}">
                            @csrf @method('PUT')
                            <div class="col-md-4"><label class="form-label small mb-1">Name</label><input name="name" class="form-control" value="{{ $c->name }}" required></div>
                            <div class="col-md-5"><label class="form-label small mb-1">Description</label><input name="description" class="form-control" value="{{ $c->description }}"></div>
                            <div class="col-md-1"><label class="form-label small mb-1">Sort</label><input name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ $c->sort_order }}"></div>
                            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Save</button></div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">No categories yet. Use "Add a category".</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
