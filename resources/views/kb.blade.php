@extends('layouts.app')
@section('title', 'Knowledgebase')
@section('content')
<h1 class="h4 mb-3">Knowledgebase</h1>
{{-- Replace this list with a database table when you are ready. --}}
<div class="row g-3">
    @foreach ([
        ['Resetting your password', 'Use the reset link on the sign-in page. Links last 30 minutes.'],
        ['Updating billing details', 'Open Billing, choose a contact, then save.'],
        ['Getting API access', 'Request access through a Sales inquiry ticket.'],
    ] as [$title, $text])
        <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body"><h2 class="h6">{{ $title }}</h2><p class="text-secondary mb-0">{{ $text }}</p></div></div></div>
    @endforeach
</div>
@endsection
