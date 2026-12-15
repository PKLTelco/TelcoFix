@extends('layouts.app')
@section('title', 'Forms')
@section('content')
<div class="wrap" style="max-width:900px"><div class="main">
    @include('partials.settings-tabs')
    <h1 style="font-size:22px">Ticket forms</h1>
    <p class="mut" style="margin:0">Choose a form to edit. A client's form is built from three layers: fields for all help topics, the fields of the topic's department, and the topic's own fields.</p>

    <div class="card np picker" role="list" aria-label="Forms">
        <a class="pick" role="listitem" href="{{ route('settings.forms.show', 'all') }}">
            <span><b>All help topics</b><span class="mut">Shown on every ticket form</span></span>
            <span class="pill">{{ $allCount }} {{ $allCount === 1 ? 'field' : 'fields' }}</span>
        </a>
        @foreach ($departments as $d)
            @php $dn = $deptCounts[$d->id] ?? 0; @endphp
            <a class="pick" role="listitem" href="{{ route('settings.forms.show', 'dept-'.$d->id) }}">
                <span><b>{{ $d->name }} department</b><span class="mut">Shown on every {{ $d->name }} help topic</span></span>
                <span class="pill">{{ $dn }} {{ $dn === 1 ? 'field' : 'fields' }}</span>
            </a>
            @foreach ($d->topics as $t)
                @php $tn = $topicCounts[$t->id] ?? 0; @endphp
                <a class="pick sub" role="listitem" href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">
                    <span><b>{{ $t->name }}</b><span class="mut">Help topic in {{ $d->name }}</span></span>
                    <span class="pill">{{ $tn }} {{ $tn === 1 ? 'field' : 'fields' }}</span>
                </a>
            @endforeach
        @endforeach
    </div>
</div></div>
@endsection
