@extends('layouts.app')
@section('title', 'New ticket')
@section('content')
<div class="row g-4 justify-content-center">
    <div class="col-lg-8">
        <form class="card" method="POST" action="{{ route('my.tickets.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body p-4">
                <h1 class="h4 mb-4">Open a new ticket</h1>
                <div class="mb-3">
                    <label for="topic_id" class="form-label">Help topic</label>
                    <select id="topic_id" name="topic_id" class="form-select" required>
                        @foreach ($topics as $topic)
                            <option value="{{ $topic->id }}" data-dept="{{ $topic->department_id }}" data-due="{{ $dueByTopic[$topic->id] }}" @selected(old('topic_id') == $topic->id)>{{ $topic->name }}</option>
                        @endforeach
                    </select>
                    @error('topic_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <div id="due-note" class="form-text">We aim to reply by <strong id="due-text"></strong> ({{ config('app.timezone') }}).</div>
                </div>

                {{-- Custom fields set up by the admin under Settings > Forms. Shown only for the chosen help topic. --}}
                @foreach ($fields as $field)
                    @include('partials.field-input', ['field' => $field])
                @endforeach

                <div class="mb-3"><label for="subject" class="form-label">Subject</label><input id="subject" name="subject" class="form-control" value="{{ old('subject') }}" required>
                    @error('subject')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label for="message" class="form-label">Message</label><textarea id="message" name="message" rows="6" class="form-control" required>{{ old('message') }}</textarea>
                    @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Create ticket</button><a class="btn btn-outline-secondary" href="{{ route('my.tickets.index') }}">Cancel</a></div>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        @include('partials.support-hours')
        <div class="card mt-3"><div class="card-body small">
            Looking for a quick answer? Search the <a href="{{ route('kb.index') }}">knowledgebase</a> before you open a ticket.
        </div></div>
    </div>
</div>
<script>
    // Show only the custom fields that belong to the chosen help topic: fields for all topics,
    // fields for the topic's department, and the topic's own fields.
    (function () {
        var topic = document.getElementById('topic_id');
        function sync() {
            var option = topic.options[topic.selectedIndex];
            document.getElementById('due-text').textContent = option ? option.getAttribute('data-due') : '';
            var dept = option ? option.getAttribute('data-dept') : '';
            document.querySelectorAll('[data-scope]').forEach(function (box) {
                var scope = box.dataset.scope;
                var show = scope === 'all' || scope === 'topic:' + topic.value || scope === 'dept:' + dept;
                box.hidden = !show;
                box.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !show; });
            });
        }
        topic.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection
