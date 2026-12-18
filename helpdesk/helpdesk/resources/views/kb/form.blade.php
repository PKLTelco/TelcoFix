@extends('layouts.app')
@section('title', $article->exists ? 'Edit article' : 'New article')
@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
    <form class="card" method="POST" action="{{ $article->exists ? route('kb.update', $article) : route('kb.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($article->exists) @method('PUT') @endif
        <div class="card-body p-4">
            <h1 class="h4 mb-4">{{ $article->exists ? 'Edit article' : 'New article' }}</h1>
            <div class="row g-3">
                <div class="col-md-8"><label for="title" class="form-label">Title</label><input id="title" name="title" class="form-control" value="{{ old('title', $article->title) }}" required>
                    @error('title')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="col-md-4"><label for="kb_category_id" class="form-label">Category</label>
                    <select id="kb_category_id" name="kb_category_id" class="form-select">
                        <option value="">Uncategorized</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('kb_category_id', $article->kb_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="col-12"><label for="body" class="form-label">Article</label>
                    <textarea id="body" name="body" rows="16" class="form-control font-monospace" required>{{ old('body', $article->body) }}</textarea>
                    <div class="form-text">You can use Markdown: <code>## Heading</code>, <code>**bold**</code>, <code>- list item</code>, <code>1. numbered step</code>, <code>[link text](https://example.com)</code>.</div>
                    @error('body')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="col-12">
                    <label for="attachments" class="form-label">Attach files <span class="text-secondary fw-normal">(optional)</span></label>
                    <input id="attachments" name="attachments[]" type="file" class="form-control" multiple>
                    <div class="form-text">Up to 10 files, {{ round(config('helpdesk.max_upload_kb') / 1024, 1) }} MB each. Allowed: {{ config('helpdesk.allowed_files') }}. Clients download them from the article.</div>
                    @error('attachments')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('attachments.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @if ($article->exists && $article->attachments->isNotEmpty())
                        <div class="mt-3"><div class="form-label mb-1">Attached files</div>
                            @foreach ($article->attachments as $f)
                                <div class="form-check"><input class="form-check-input" type="checkbox" id="rm{{ $f->id }}" name="remove_attachments[]" value="{{ $f->id }}"><label class="form-check-label" for="rm{{ $f->id }}">Remove <a href="{{ route('kb.attachments.download', $f) }}">{{ $f->original_name }}</a> <span class="text-secondary">({{ max(1, round($f->size / 1024)) }} KB)</span></label></div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $article->is_published))><label class="form-check-label" for="is_published">Published (clients can read it). Untick to keep it as a draft only staff can see.</label></div></div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit">{{ $article->exists ? 'Save article' : 'Create article' }}</button>
                <a class="btn btn-outline-secondary" href="{{ $article->exists ? route('kb.show', $article) : route('kb.index') }}">Cancel</a>
            </div>
        </div>
    </form>
</div></div>
@endsection
