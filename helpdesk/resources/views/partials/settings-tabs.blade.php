@php
    $tabs = [
        ['Departments', 'settings.departments.index', ['settings.departments.*']],
        ['Help topics', 'settings.topics.index', ['settings.topics.*']],
        ['Forms', 'settings.forms.index', ['settings.forms.*']],
        ['SLA plans', 'settings.sla.index', ['settings.sla.*']],
        ['Business hours', 'settings.hours.index', ['settings.hours.*', 'settings.holidays.*']],
    ];
@endphp
<div class="tabs" role="navigation" aria-label="Settings sections">
    @foreach ($tabs as [$label, $route, $active])
        <a href="{{ route($route) }}" @class(['on' => request()->routeIs(...$active)])>{{ $label }}</a>
    @endforeach
</div>
