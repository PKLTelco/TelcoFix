@extends('layouts.app')
@section('title', 'Add a canned reply')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Canned replies', 'canned.index', ['canned.index']], ['Add a canned reply', 'canned.create', ['canned.create']]]])
<div class="row justify-content-center"><div class="col-lg-8">
<form class="card" method="POST" action="{{ route('canned.store') }}">
    @csrf
    <div class="card-body p-4">
        <h1 class="h4 mb-2">Add a canned reply</h1>
        <p class="text-secondary small mb-3">Placeholders are filled in for each ticket:
            @foreach (\App\Models\CannedResponse::PLACEHOLDERS as $tag => $meaning)<code title="{{ ucfirst($meaning) }}">{{ $tag }}</code> @endforeach</p>
        <div class="mb-3"><label for="title" class="form-label">Title</label><input id="title" name="title" class="form-control" value="{{ old('title') }}" required></div>
        <div class="mb-3"><label for="body" class="form-label">Reply text</label><textarea id="body" name="body" rows="6" class="form-control" required>{{ old('body') }}</textarea></div>
        @include('partials.error')
        <button class="btn btn-primary mt-3" type="submit">Add canned reply</button>
    </div>
</form>
</div></div>
@endsection
