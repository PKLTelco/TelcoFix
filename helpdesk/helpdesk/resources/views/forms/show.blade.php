@extends('layouts.app')
@section('title', 'Edit form')
@section('content')
@php
    $title = $topic ? $topic->name : ($department ? $department->name.' department' : 'All help topics');
    $subtitle = $topic
        ? 'Help topic in the '.$department->name.' department'
        : ($department ? 'These fields appear on every '.$department->name.' help topic' : 'These fields appear on every ticket form');
@endphp
@include('partials.settings-tabs')
<div class="pt-3">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <div class="small text-secondary"><a href="{{ route('settings.forms.index') }}">Forms</a> /</div>
            <h1 class="h4 mb-0">{{ $title }}</h1>
            <span class="text-secondary">{{ $subtitle }}</span>
        </div>
        <div>
            <label for="switch" class="form-label small text-secondary mb-1">Switch form</label>
            <select id="switch" class="form-select" onchange="if (this.value) window.location.href = this.value">
                <option value="{{ route('settings.forms.show', 'all') }}" @selected(! $department)>All help topics</option>
                @foreach ($departments as $d)
                    <optgroup label="{{ $d->name }}">
                        <option value="{{ route('settings.forms.show', 'dept-'.$d->id) }}" @selected(! $topic && $department && $department->id == $d->id)>{{ $d->name }} department (all its topics)</option>
                        @foreach ($d->topics as $t)
                            <option value="{{ route('settings.forms.show', 'topic-'.$t->id) }}" @selected($topic && $topic->id == $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>
    @include('partials.error')

    <div class="card mb-3 mt-3"><div class="card-body">
        <h2 class="h6">Fields on this form</h2>
        @forelse ($fields as $f)
            <div class="border-top pt-3 mt-3">
                <form method="POST" action="{{ route('settings.forms.update', $f) }}">
                    @csrf @method('PUT')
                    <div class="row g-3 align-items-end">
                        <div class="col-md-7"><label for="l{{ $f->id }}" class="form-label">Label <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\FormField::TYPES[$f->type] }}</span></label><input id="l{{ $f->id }}" name="label" class="form-control" value="{{ $f->label }}" required></div>
                        <div class="col-6 col-md-2"><label for="s{{ $f->id }}" class="form-label">Sort</label><input id="s{{ $f->id }}" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ $f->sort_order }}"></div>
                        <div class="col-6 col-md-3"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="r{{ $f->id }}" name="required" value="1" @checked($f->required)><label class="form-check-label" for="r{{ $f->id }}">Required</label></div></div>
                    </div>
                    @if ($f->type === 'list')
                        <div class="mt-3"><label for="o{{ $f->id }}" class="form-label">Choices (one per line)</label><textarea id="o{{ $f->id }}" name="options" rows="4" class="form-control">{{ $f->options }}</textarea></div>
                    @endif
                    <button class="btn btn-sm btn-outline-primary mt-3" type="submit">Save field</button>
                </form>
                <form method="POST" action="{{ route('settings.forms.destroy', $f) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove field</button></form>
            </div>
        @empty
            <p class="text-secondary mb-0 mt-2">This form has no fields of its own yet. Add one below.</p>
        @endforelse
    </div></div>

    @if ($shared->isNotEmpty())
        <div class="card mb-3"><div class="card-body">
            <h2 class="h6 mb-1">Also shown on this form</h2>
            <p class="text-secondary small">These come from a wider form. Edit them there.</p>
            <ul class="list-group list-group-flush">
                @foreach ($shared as $f)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $f->label }} <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\FormField::TYPES[$f->type] }}</span></span>
                        <span class="text-secondary small">{{ $f->required ? 'Required' : 'Optional' }} &middot;
                            @if ($f->department_id)<a href="{{ route('settings.forms.show', 'dept-'.$f->department_id) }}">{{ $department->name }} department</a>
                            @else<a href="{{ route('settings.forms.show', 'all') }}">All help topics</a>@endif</span>
                    </li>
                @endforeach
            </ul>
        </div></div>
    @endif

    <form class="card" method="POST" action="{{ route('settings.forms.store') }}">
        @csrf
        <input type="hidden" name="topic_id" value="{{ $topic?->id }}">
        <input type="hidden" name="department_id" value="{{ $topic ? '' : $department?->id }}">
        <div class="card-body">
            <h2 class="h6 mb-3">Add a field to this form</h2>
            <div class="row g-3">
                <div class="col-md-6"><label for="nlabel" class="form-label">Label</label><input id="nlabel" name="label" class="form-control" value="{{ old('label') }}" required></div>
                <div class="col-md-4"><label for="ntype" class="form-label">Type</label>
                    <select id="ntype" name="type" class="form-select">@foreach (\App\Models\FormField::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-2"><label for="nsort" class="form-label">Sort</label><input id="nsort" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ old('sort_order', 0) }}"></div>
                <div class="col-12"><label for="noptions" class="form-label">Choices for a list (one per line)</label><textarea id="noptions" name="options" rows="3" class="form-control">{{ old('options') }}</textarea></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="nreq" name="required" value="1" @checked(old('required'))><label class="form-check-label" for="nreq">Required</label></div></div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Add field</button>
        </div>
    </form>
</div>
@endsection
