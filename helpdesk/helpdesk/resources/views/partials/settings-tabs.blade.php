@php
    $tabs = [
        ['Departments', 'settings.departments.index', ['settings.departments.*']],
        ['Help topics', 'settings.topics.index', ['settings.topics.*']],
        ['Forms', 'settings.forms.index', ['settings.forms.*']],
        ['SLA plans', 'settings.sla.index', ['settings.sla.*']],
        ['Business hours', 'settings.hours.index', ['settings.hours.*', 'settings.holidays.*']],
    ];
@endphp
<ul class="nav nav-tabs mb-1" aria-label="Settings sections">
    @foreach ($tabs as [$label, $route, $active])
        <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs(...$active)]) href="{{ route($route) }}">{{ $label }}</a></li>
    @endforeach
</ul>
