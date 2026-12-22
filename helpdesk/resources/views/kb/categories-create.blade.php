@extends('layouts.app')
@section('title', 'Add a category')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Categories', 'kb.categories.index', ['kb.categories.index']], ['Add a category', 'kb.categories.create', ['kb.categories.create']]]])
<div class="row justify-content-center"><div class="col-lg-7">
<form class="card" method="POST" action="{{ route('kb.categories.store') }}">
    @csrf
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Add a category</h1>
        <div class="row g-3">
            <div class="col-md-8"><label for="cname" class="form-label">Name</label><input id="cname" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-4"><label for="csort" class="form-label">Sort</label><input id="csort" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', 0) }}" class="form-control"></div>
            <div class="col-12"><label for="cdesc" class="form-label">Description <span class="text-secondary fw-normal">(optional)</span></label><input id="cdesc" name="description" class="form-control" value="{{ old('description') }}"></div>
        </div>
        @include('partials.error')
        <button class="btn btn-primary mt-3" type="submit">Add category</button>
    </div>
</form>
</div></div>
@endsection
