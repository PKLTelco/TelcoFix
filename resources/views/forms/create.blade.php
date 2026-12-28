@extends('layouts.app')
@section('title', 'Add a field')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <div class="small text-secondary mb-2"><a href="{{ route('settings.forms.index', ['form' => 'topic-'.$topic->id]) }}">{{ $department->name }} - {{ $topic->name }}</a> /</div>
    <form class="card" method="POST" action="{{ route('settings.forms.store') }}">
        @csrf
        <input type="hidden" name="topic_id" value="{{ $topic->id }}">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Add a field</h1>
            <p class="text-secondary mb-4">It is added to the form of <strong>{{ $department->name }} - {{ $topic->name }}</strong>.</p>
            <div class="row g-3">
                <div class="col-md-6"><label for="nlabel" class="form-label">Label</label><input id="nlabel" name="label" class="form-control" value="{{ old('label') }}" required></div>
                <div class="col-md-4"><label for="ntype" class="form-label">Type</label>
                    <select id="ntype" name="type" class="form-select">@foreach (\App\Models\FormField::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-2"><label for="nsort" class="form-label">Sort</label><input id="nsort" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ old('sort_order', 0) }}"></div>
                <div class="col-12"><label for="noptions" class="form-label">Choices for a dropdown (one per line)</label><textarea id="noptions" name="options" rows="4" class="form-control">{{ old('options') }}</textarea></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="nreq" name="required" value="1" @checked(old('required'))><label class="form-check-label" for="nreq">Required</label></div></div>
            </div>
            @include('partials.error')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit">Add field</button>
                <a class="btn btn-outline-secondary" href="{{ route('settings.forms.index', ['form' => 'topic-'.$topic->id]) }}">Cancel</a>
            </div>
        </div>
    </form>
</div>
@endsection
