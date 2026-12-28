@extends('layouts.app')
@section('title', 'Help center')
@section('content')
<div class="hero">
    <h1 style="font-size:30px;margin-bottom:8px">How can we help?</h1>
    <p style="margin:0;color:#C9D4E5">Sign in to open a ticket and follow its progress.</p>
</div>
<div class="wrap" style="max-width:1100px">
    <div class="card main"><h2 style="font-size:20px">Already a client?</h2>
        <p class="mut" style="margin:0">Sign in to see all your tickets in one table and reply to our team.</p>
        <div><a class="btn" href="{{ route('login') }}">Sign in</a></div></div>
    <div class="card main"><h2 style="font-size:20px">New here?</h2>
        <p class="mut" style="margin:0">Create a free account. You get a client ID and can open tickets right away.</p>
        <div><a class="btn alt" href="{{ route('register') }}">Create an account</a></div></div>
    <div class="card main"><h2 style="font-size:20px">Looking for answers?</h2>
        <p class="mut" style="margin:0">Browse common questions before you open a ticket.</p>
        <div><a class="btn alt" href="{{ route('kb') }}">Knowledgebase</a></div></div>
</div>
@endsection
