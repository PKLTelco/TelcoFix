@extends('layouts.app')
@section('title', 'Canned replies')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Canned replies', 'canned.index', ['canned.index']], ['Add a canned reply', 'canned.create', ['canned.create']]]])
<h1 class="h4">Canned replies</h1>
<p class="text-secondary">Saved answers all staff can insert into a reply. Click Edit to change one in place.</p>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Title</th><th>Text</th><th></th></tr></thead>
            <tbody>
            @forelse ($responses as $r)
                <tr>
                    <td class="fw-semibold">{{ $r->title }}</td>
                    <td class="text-secondary small">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $r->body), 90) }}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit{{ $r->id }}" aria-expanded="false" aria-controls="edit{{ $r->id }}">Edit</button>
                        <form class="d-inline" method="POST" action="{{ route('canned.destroy', $r) }}" onsubmit="return confirm('Delete this canned reply?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Delete</button></form>
                    </td>
                </tr>
                <tr class="collapse" id="edit{{ $r->id }}">
                    <td colspan="3" class="bg-body-tertiary">
                        <form class="p-2" method="POST" action="{{ route('canned.update', $r) }}">
                            @csrf @method('PUT')
                            <div class="row g-2">
                                <div class="col-md-4"><input name="title" class="form-control" value="{{ $r->title }}" required aria-label="Title"></div>
                                <div class="col-md-8"><textarea name="body" rows="4" class="form-control" required aria-label="Reply text">{{ $r->body }}</textarea></div>
                            </div>
                            <button class="btn btn-sm btn-primary mt-2" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-secondary">No canned replies yet. Use "Add a canned reply".</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
