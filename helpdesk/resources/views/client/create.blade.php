@extends('layouts.app')
@section('title', 'New ticket')
@section('content')
<div class="wrap" style="max-width:800px">
    <form class="card main form" method="POST" action="{{ route('my.tickets.store') }}" enctype="multipart/form-data">
        @csrf
        <h1 style="font-size:22px">Open a new ticket</h1>
        <div><label for="topic_id">Help topic</label>
            <select id="topic_id" name="topic_id" required>
                @foreach ($topics as $topic)
                    <option value="{{ $topic->id }}" @selected(old('topic_id') == $topic->id)>{{ $topic->name }}</option>
                @endforeach
            </select>
            @error('topic_id')<div class="err">{{ $message }}</div>@enderror</div>

        {{-- Custom fields set up by the admin under Forms. Shown only for the chosen help topic. --}}
        @foreach ($fields as $field)
            @include('partials.field-input', ['field' => $field])
        @endforeach

        <div><label for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject') }}" required>
            @error('subject')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label for="message">Message</label><textarea id="message" name="message" rows="6" required>{{ old('message') }}</textarea>
            @error('message')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="row"><button class="btn" type="submit">Create ticket</button><a class="btn alt" href="{{ route('my.tickets.index') }}">Cancel</a></div>
    </form>
</div>
<script>
    // Show only the custom fields that belong to the selected help topic.
    (function () {
        var topic = document.getElementById('topic_id');
        function sync() {
            document.querySelectorAll('[data-topic]').forEach(function (box) {
                var show = box.dataset.topic === 'all' || box.dataset.topic === topic.value;
                box.hidden = !show;
                box.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !show; });
            });
        }
        topic.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection
