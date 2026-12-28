@props(['value'])
@php
    $color = ['open' => 'primary', 'overdue' => 'danger', 'answered' => 'success', 'closed' => 'secondary'][$value] ?? 'secondary';
@endphp
<span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis border border-{{ $color }}-subtle">{{ ucfirst($value) }}</span>
