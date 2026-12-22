{{-- Tabs for a section: a list page and an "add" page. Usage: @include('partials.section-tabs', ['tabs' => [[label, route, [active route names]], ...]]) --}}
<ul class="nav nav-pills mb-3" aria-label="Section">
    @foreach ($tabs as [$label, $route, $active])
        <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs(...$active)]) href="{{ route($route) }}">{{ $label }}</a></li>
    @endforeach
</ul>
