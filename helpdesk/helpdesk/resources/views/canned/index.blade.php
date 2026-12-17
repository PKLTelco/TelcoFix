@extends('layouts.app')
@section('title', 'Canned replies')
@section('content')
<h1 class="h4">Canned replies</h1>
<p class="text-secondary">Saved answers that staff can insert into a reply with one click. Everyone on the staff shares this list. You can use these placeholders and they are filled in for each ticket:</p>
<p>
    @foreach (\App\Models\CannedResponse::PLACEHOLDERS as $tag => $meaning)
        <code title="{{ ucfirst($meaning) }}">{{ $tag }}</code>@unless ($loop->last) &nbsp;@endunless
    @endforeach
</p>

<form class="card mb-4" method="POST" action="{{ route('canned.store') }}">
    @csrf
    <div class="card-body">
        <h2 class="h6 mb-3">Add a canned reply</h2>
        <div class="mb-3"><label for="title" class="form-label">Title</label><input id="title" name="title" class="form-control" value="{{ old('title') }}" required></div>
        <div class="mb-3"><label for="body" class="form-label">Reply text</label><textarea id="body" name="body" rows="5" class="form-control" required>{{ old('body') }}</textarea></div>
        @include('partials.error')
        <button class="btn btn-primary mt-3" type="submit">Add canned reply</button>
    </div>
</form>

@forelse ($responses as $r)
    <div class="card mb-3"><div class="card-body">
        <form method="POST" action="{{ route('canned.update', $r) }}">
            @csrf @method('PUT')
            <div class="mb-3"><label for="t{{ $r->id }}" class="form-label">Title</label><input id="t{{ $r->id }}" name="title" class="form-control" value="{{ $r->title }}" required></div>
            <div class="mb-3"><label for="b{{ $r->id }}" class="form-label">Reply text</label><textarea id="b{{ $r->id }}" name="body" rows="5" class="form-control" required>{{ $r->body }}</textarea></div>
            <button class="btn btn-outline-primary" type="submit">Save</button>
        </form>
        <form class="mt-2" method="POST" action="{{ route('canned.destroy', $r) }}" onsubmit="return confirm('Delete this canned reply?')">@csrf @method('DELETE')<button class="btn btn-outline-secondary" type="submit">Delete</button></form>
    </div></div>
@empty
    <div class="card"><div class="card-body text-secondary">No canned replies yet. Add one above.</div></div>
@endforelse
@endsection
