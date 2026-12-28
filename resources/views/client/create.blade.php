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
                            <option value="{{ $topic->id }}"
                                data-due="{{ $dueByTopic[$topic->id] }}"
                                data-subject="{{ $topic->show_subject ? 1 : 0 }}"
                                data-message="{{ $topic->show_message ? 1 : 0 }}"
                                @selected(old('topic_id') == $topic->id)>{{ $topic->name }}</option>
                        @endforeach
                    </select>
                    @error('topic_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <div class="form-text">We aim to reply by <strong id="due-text"></strong> ({{ config('app.timezone') }}).</div>
                </div>

                {{-- The questions of the chosen help topic. Each field is shown only for its topic. --}}
                @foreach ($fields as $field)
                    @include('partials.field-input', ['field' => $field])
                @endforeach

                <div class="mb-3" id="subject-box">
                    <label for="subject" class="form-label">Subject</label>
                    <input id="subject" name="subject" class="form-control" value="{{ old('subject') }}" required>
                    @error('subject')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3" id="message-box">
                    <label for="message" class="form-label">Message</label>
                    <textarea id="message" name="message" rows="6" class="form-control" required>{{ old('message') }}</textarea>
                    @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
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
    // Shows the questions of the chosen help topic, and hides the subject or message when that topic does not ask for them.
    (function () {
        var topic = document.getElementById('topic_id');
        var subjectBox = document.getElementById('subject-box'), messageBox = document.getElementById('message-box');
        function setBox(box, show) {
            box.hidden = !show;
            box.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !show; });
        }
        function sync() {
            var option = topic.options[topic.selectedIndex];
            document.getElementById('due-text').textContent = option ? option.getAttribute('data-due') : '';
            setBox(subjectBox, !!option && option.getAttribute('data-subject') === '1');
            setBox(messageBox, !!option && option.getAttribute('data-message') === '1');
            document.querySelectorAll('[data-scope]').forEach(function (box) {
                setBox(box, box.dataset.scope === 'topic:' + topic.value);
            });
        }
        topic.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection
