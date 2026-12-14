@if ($items->isNotEmpty())
    <div class="files" style="margin-top:8px">
        @foreach ($items as $a)
            <a href="{{ route('attachments.download', $a) }}">&#128206; {{ $a->original_name }}</a><span class="mut">({{ max(1, round($a->size / 1024)) }} KB)</span>
        @endforeach
    </div>
@endif
