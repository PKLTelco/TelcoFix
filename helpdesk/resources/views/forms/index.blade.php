@extends('layouts.app')
@section('title', 'Forms')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <h1 class="h4">Ticket forms</h1>
    <p class="text-secondary">Choose a form to edit. A client's form is built from three layers: fields for all help topics, the fields of the topic's department, and the topic's own fields.</p>

    <div class="card"><div class="list-group list-group-flush picker" aria-label="Forms">
        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('settings.forms.show', 'all') }}">
            <span><strong>All help topics</strong><br><span class="text-secondary small">Shown on every ticket form</span></span>
            <span class="badge bg-primary-subtle text-primary-emphasis">{{ $allCount }} {{ $allCount === 1 ? 'field' : 'fields' }}</span>
        </a>
        @foreach ($departments as $d)
            @php $dn = $deptCounts[$d->id] ?? 0; @endphp
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('settings.forms.show', 'dept-'.$d->id) }}">
                <span><strong>{{ $d->name }} department</strong><br><span class="text-secondary small">Shown on every {{ $d->name }} help topic</span></span>
                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $dn }} {{ $dn === 1 ? 'field' : 'fields' }}</span>
            </a>
            @foreach ($d->topics as $t)
                @php $tn = $topicCounts[$t->id] ?? 0; @endphp
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3 ps-5" href="{{ route('settings.forms.show', 'topic-'.$t->id) }}">
                    <span><strong>{{ $t->name }}</strong><br><span class="text-secondary small">Help topic in {{ $d->name }}</span></span>
                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ $tn }} {{ $tn === 1 ? 'field' : 'fields' }}</span>
                </a>
            @endforeach
        @endforeach
    </div></div>
</div>
@endsection
