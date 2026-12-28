@extends('layouts.app')
@section('title', 'Forms')
@section('content')
<div class="wrap"><div class="main">
    <h1 style="font-size:22px">Ticket forms</h1>
    <p class="mut" style="margin:0">Add fields to the form clients fill in when they open a ticket. Fields set to "All help topics" always appear; the others appear only for their topic. Lower sort numbers come first.</p>
    @include('partials.error')

    @php
        $groups = collect([['title' => 'All help topics', 'fields' => $fields->whereNull('topic_id')]])
            ->concat($topics->map(fn ($t) => ['title' => $t->name, 'fields' => $fields->where('topic_id', $t->id)]));
    @endphp

    @foreach ($groups as $group)
        <div class="card">
            <b>{{ $group['title'] }}</b>
            @forelse ($group['fields'] as $f)
                <div style="border-top:1px solid #EEF1F5;margin-top:12px;padding-top:12px">
                    <form class="form" method="POST" action="{{ route('settings.forms.update', $f) }}">
                        @csrf @method('PUT')
                        <div class="row" style="align-items:flex-end">
                            <div class="grow"><label for="l{{ $f->id }}">Label <span class="pill">{{ \App\Models\FormField::TYPES[$f->type] }}</span></label><input id="l{{ $f->id }}" name="label" value="{{ $f->label }}" required></div>
                            <div style="width:90px"><label for="s{{ $f->id }}">Sort</label><input id="s{{ $f->id }}" name="sort_order" type="number" min="0" max="999" value="{{ $f->sort_order }}"></div>
                            <label class="inline" style="min-height:44px"><input type="checkbox" name="required" value="1" @checked($f->required)> Required</label>
                        </div>
                        @if ($f->type === 'list')
                            <div><label for="o{{ $f->id }}">Choices (one per line)</label><textarea id="o{{ $f->id }}" name="options" rows="3">{{ $f->options }}</textarea></div>
                        @endif
                        <div><button class="btn alt small" type="submit">Save field</button></div>
                    </form>
                    <form method="POST" action="{{ route('settings.forms.destroy', $f) }}" style="margin-top:8px">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove field</button></form>
                </div>
            @empty
                <p class="mut" style="margin:8px 0 0">No custom fields.</p>
            @endforelse
        </div>
    @endforeach

    <form class="card form" method="POST" action="{{ route('settings.forms.store') }}">
        @csrf
        <h2 style="font-size:18px">Add a field</h2>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="nlabel">Label</label><input id="nlabel" name="label" value="{{ old('label') }}" required></div>
            <div class="grow"><label for="ntype">Type</label>
                <select id="ntype" name="type">@foreach (\App\Models\FormField::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>@endforeach</select></div>
        </div>
        <div class="row" style="align-items:flex-start">
            <div class="grow"><label for="ntopic">Show for</label>
                <select id="ntopic" name="topic_id"><option value="">All help topics</option>@foreach ($topics as $t)<option value="{{ $t->id }}" @selected(old('topic_id') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
            <div style="width:110px"><label for="nsort">Sort</label><input id="nsort" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', 0) }}"></div>
        </div>
        <div><label for="noptions">Choices for a list (one per line)</label><textarea id="noptions" name="options" rows="3">{{ old('options') }}</textarea></div>
        <label class="inline"><input type="checkbox" name="required" value="1" @checked(old('required'))> Required</label>
        <div><button class="btn" type="submit">Add field</button></div>
    </form>
</div></div>
@endsection
