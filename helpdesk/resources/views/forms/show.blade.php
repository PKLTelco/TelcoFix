@extends('layouts.app')
@section('title', 'Edit form')
@section('content')
@php
    $title = $topic ? $topic->name : ($department ? $department->name.' department' : 'All help topics');
    $subtitle = $topic
        ? 'Help topic in the '.$department->name.' department'
        : ($department ? 'These fields appear on every '.$department->name.' help topic' : 'These fields appear on every ticket form');
@endphp
<div class="wrap" style="max-width:900px"><div class="main">
    @include('partials.settings-tabs')
    <div class="row sb">
        <div>
            <div class="mut"><a href="{{ route('settings.forms.index') }}">Forms</a> /</div>
            <h1 style="font-size:22px">{{ $title }}</h1>
            <span class="mut">{{ $subtitle }}</span>
        </div>
        <div>
            <label for="switch" class="mut" style="font-weight:400">Switch form</label>
            <select id="switch" onchange="if (this.value) window.location.href = this.value">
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

    <div class="card">
        <b>Fields on this form</b>
        @forelse ($fields as $f)
            <div style="border-top:1px solid #EEF1F5;margin-top:12px;padding-top:12px">
                <form class="form" method="POST" action="{{ route('settings.forms.update', $f) }}">
                    @csrf @method('PUT')
                    <div class="row" style="align-items:flex-end">
                        <div class="grow"><label for="l{{ $f->id }}">Label <span class="pill">{{ \App\Models\FormField::TYPES[$f->type] }}</span></label><input id="l{{ $f->id }}" name="label" value="{{ $f->label }}" required></div>
                        <div style="width:90px"><label for="s{{ $f->id }}">Sort</label><input id="s{{ $f->id }}" name="sort_order" type="number" min="0" max="999" value="{{ $f->sort_order }}"></div>
                        <label class="inline" style="min-height:44px"><input type="checkbox" name="required" value="1" @checked($f->required)> Required</label>
                    </div>
                    @if ($f->type === 'list')
                        <div><label for="o{{ $f->id }}">Choices (one per line)</label><textarea id="o{{ $f->id }}" name="options" rows="4">{{ $f->options }}</textarea></div>
                    @endif
                    <div class="row"><button class="btn alt small" type="submit">Save field</button></div>
                </form>
                <form method="POST" action="{{ route('settings.forms.destroy', $f) }}" style="margin-top:8px">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove field</button></form>
            </div>
        @empty
            <p class="mut" style="margin:8px 0 0">This form has no fields of its own yet. Add one below.</p>
        @endforelse
    </div>

    @if ($shared->isNotEmpty())
        <div class="card">
            <b>Also shown on this form</b>
            <p class="mut" style="margin:4px 0 0">These come from a wider form. Edit them there.</p>
            <ul class="plain">
                @foreach ($shared as $f)
                    <li>
                        <span>{{ $f->label }} <span class="pill">{{ \App\Models\FormField::TYPES[$f->type] }}</span></span>
                        <span class="mut">{{ $f->required ? 'Required' : 'Optional' }} &middot;
                            @if ($f->department_id)<a href="{{ route('settings.forms.show', 'dept-'.$f->department_id) }}">{{ $department->name }} department</a>
                            @else<a href="{{ route('settings.forms.show', 'all') }}">All help topics</a>@endif</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="card form" method="POST" action="{{ route('settings.forms.store') }}">
        @csrf
        <input type="hidden" name="topic_id" value="{{ $topic?->id }}">
        <input type="hidden" name="department_id" value="{{ $topic ? '' : $department?->id }}">
        <h2 style="font-size:18px">Add a field to this form</h2>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="nlabel">Label</label><input id="nlabel" name="label" value="{{ old('label') }}" required></div>
            <div class="grow"><label for="ntype">Type</label>
                <select id="ntype" name="type">@foreach (\App\Models\FormField::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>@endforeach</select></div>
            <div style="width:110px"><label for="nsort">Sort</label><input id="nsort" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', 0) }}"></div>
        </div>
        <div><label for="noptions">Choices for a list (one per line)</label><textarea id="noptions" name="options" rows="3">{{ old('options') }}</textarea></div>
        <label class="inline"><input type="checkbox" name="required" value="1" @checked(old('required'))> Required</label>
        <div><button class="btn" type="submit">Add field</button></div>
    </form>
</div></div>
@endsection
