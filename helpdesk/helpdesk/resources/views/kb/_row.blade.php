<a class="list-group-item list-group-item-action" href="{{ route('kb.show', $a) }}">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <span class="fw-semibold">{{ $a->title }}</span>
        @unless ($a->is_published)<span class="badge text-bg-warning">Draft</span>@endunless
    </div>
    <div class="text-secondary small">{{ $a->excerpt(110) }}</div>
</a>
