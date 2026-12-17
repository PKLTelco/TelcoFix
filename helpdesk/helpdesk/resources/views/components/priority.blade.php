@props(['value'])
@php
    $color = ['low' => 'secondary', 'normal' => 'light', 'high' => 'warning', 'urgent' => 'danger'][$value] ?? 'light';
@endphp
<span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis border border-{{ $color }}-subtle">{{ ucfirst($value) }}</span>
