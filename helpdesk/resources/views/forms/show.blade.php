@extends('layouts.app')
@section('title', 'Edit form')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    @if (! $topic)
        <div class="card"><div class="card-body text-secondary">There are no help topics yet. Add a help topic first, then its form appears here.</div></div>
    @else
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h4 mb-0">{{ $department->name }} - {{ $topic->name }}</h1>
                <span class="text-secondary">The questions a client sees after choosing "{{ $topic->name }}". Subject and message can be switched off on the Help topics tab.</span>
            </div>
            <div style="min-width:300px">
                <label for="switch" class="form-label small text-secondary mb-1">Form</label>
                <select id="switch" class="form-select" style="min-width:300px" onchange="if (this.value) window.location.href = this.value">
                    @php $counts = collect($options)->pluck('count', 'value'); @endphp
                    @foreach ($departments as $d)
                        @if ($d->topics->isNotEmpty())
                            <optgroup label="{{ $d->name }}">
                                @foreach ($d->topics as $t)
                                    @php $n = $counts['topic-'.$t->id] ?? 0; @endphp
                                    <option value="{{ route('settings.forms.index', ['form' => 'topic-'.$t->id]) }}" @selected($current === 'topic-'.$t->id)>{{ $t->name }} ({{ $n }} {{ $n === 1 ? 'field' : 'fields' }})</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
        @include('partials.error')

        <div class="card mb-3"><div class="card-body">
            <h2 class="h6">Fields on this form <span class="text-secondary fw-normal">({{ $total }} in total)</span></h2>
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
                <p class="text-secondary mb-0 mt-2">This form has no fields yet. Add one below.</p>
            @endforelse
        </div></div>

        <form class="card" method="POST" action="{{ route('settings.forms.store') }}">
            @csrf
            <input type="hidden" name="topic_id" value="{{ $topic->id }}">
            <div class="card-body">
                <h2 class="h6 mb-3">Add a field to {{ $department->name }} - {{ $topic->name }}</h2>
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
    @endif
</div>
@endsection
