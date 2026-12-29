@props(['value'])
@php
    $color = ['open' => 'primary', 'overdue' => 'danger', 'answered' => 'success', 'closed' => 'secondary', 'declined' => 'dark'][$value] ?? 'secondary';
@endphp
<span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis border border-{{ $color }}-subtle">{{ __('app.status.'.$value) }}</span>
