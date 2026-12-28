@if ($items->isNotEmpty())
    <div class="mt-2 small">
        @foreach ($items as $a)
            <a class="me-3 text-decoration-none" href="{{ route('attachments.download', $a) }}">&#128206; {{ $a->original_name }}</a><span class="text-secondary me-3">({{ max(1, round($a->size / 1024)) }} KB)</span>
        @endforeach
    </div>
@endif
