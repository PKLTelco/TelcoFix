@extends('layouts.app')
@section('title', 'Add an organization')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Organizations', 'organizations.index', ['organizations.index', 'organizations.show']], ['Add an organization', 'organizations.create', ['organizations.create']]]])
<div class="row justify-content-center"><div class="col-lg-7">
<form class="card" method="POST" action="{{ route('organizations.store') }}">
    @csrf
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Add an organization</h1>
        <div class="mb-3"><label for="oname" class="form-label">Name</label><input id="oname" name="name" class="form-control" value="{{ old('name') }}" required></div>
        <div class="mb-3"><label for="odesc" class="form-label">Description <span class="text-secondary fw-normal">(optional)</span></label><input id="odesc" name="description" class="form-control" value="{{ old('description') }}"></div>
        @include('partials.error')
        <button class="btn btn-primary mt-3" type="submit">Add organization</button>
    </div>
</form>
</div></div>
@endsection
