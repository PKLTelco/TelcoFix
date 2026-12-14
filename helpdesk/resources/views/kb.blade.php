@extends('layouts.app')
@section('title', 'Knowledgebase')
@section('content')
<div class="wrap"><div class="main">
    <h1 style="font-size:22px">Knowledgebase</h1>
    {{-- Replace this list with a database table when you are ready. --}}
    @foreach ([
        ['Resetting your password', 'Use the reset link on the sign-in page. Links last 30 minutes.'],
        ['Updating billing details', 'Open Billing, choose a contact, then save.'],
        ['Getting API access', 'Request access through a Sales inquiry ticket.'],
    ] as [$title, $text])
        <div class="card"><b>{{ $title }}</b><p class="mut" style="margin:6px 0 0">{{ $text }}</p></div>
    @endforeach
</div></div>
@endsection
