@extends('layouts.app')
@section('title', __('app.client.my_tickets'))
@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">{{ __('app.client.my_tickets') }}</h1>
        <span class="text-secondary">{{ __('app.client.client_id') }}:</span> <span class="badge bg-primary-subtle text-primary-emphasis">{{ auth()->user()->client_number }}</span>
    </div>
    <a class="btn btn-primary" href="{{ route('my.tickets.create') }}">{{ __('app.client.new_ticket') }}</a>
</div>

<ul class="nav nav-pills mb-3 gap-1" aria-label="{{ __('app.client.status') }}">
    <li class="nav-item"><a @class(['nav-link', 'active' => ! $status]) href="{{ route('my.tickets.index') }}">{{ __('app.client.all') }} ({{ $all->count() }})</a></li>
    @foreach (['open', 'answered', 'closed', 'declined'] as $key)
        <li class="nav-item"><a @class(['nav-link', 'active' => $status === $key]) href="{{ route('my.tickets.index', ['status' => $key]) }}">{{ __('app.status.'.$key) }} ({{ $all->where('status', $key)->count() }})</a></li>
    @endforeach
</ul>

<div class="row g-4">
<div class="col-xl-9">
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>{{ __('app.client.ticket') }}</th><th>{{ __('app.client.subject') }}</th><th>{{ __('app.client.help_topic') }}</th>
                <th>{{ __('app.client.department') }}</th><th>{{ __('app.client.status') }}</th><th>{{ __('app.client.last_updated') }}</th><th>{{ __('app.client.created') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td><a href="{{ route('my.tickets.show', $t) }}">#{{ $t->id }}</a></td>
                    <td><a href="{{ route('my.tickets.show', $t) }}">{{ $t->subject }}</a></td>
                    <td>{{ $t->topic->name }}</td>
                    <td>{{ $t->department->name }}</td>
                    <td><x-status :value="$t->status" /></td>
                    <td class="text-secondary">{{ $t->updated_at->diffForHumans() }}</td>
                    <td class="text-secondary">{{ $t->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary">{{ __('app.client.no_tickets') }} <a href="{{ route('my.tickets.create') }}">{{ __('app.client.open_first') }}</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
<div class="col-xl-3">
    @include('partials.support-hours')
</div>
</div>
@endsection
