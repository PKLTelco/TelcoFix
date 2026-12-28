@extends('layouts.app')
@section('title', 'Organizations')
@section('content')
@include('partials.section-tabs', ['tabs' => [['Organizations', 'organizations.index', ['organizations.index', 'organizations.show']], ['Add an organization', 'organizations.create', ['organizations.create']]]])
<h1 class="h4">Organizations</h1>
<p class="text-secondary">An organization is a company or an office. Clients and staff can belong to one, and new tickets prefer an agent from the client's office.</p>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Description</th><th class="text-end">Clients</th><th class="text-end">Staff</th><th class="text-end">Tickets</th><th></th></tr></thead>
            <tbody>
            @forelse ($organizations as $o)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('organizations.show', $o) }}">{{ $o->name }}</a></td>
                    <td class="text-secondary">{{ $o->description }}</td>
                    <td class="text-end">{{ $o->clients_count }}</td>
                    <td class="text-end">{{ $o->staff_count }}</td>
                    <td class="text-end">{{ $o->tickets_count }}</td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('organizations.show', $o) }}">Open</a>
                        <form class="d-inline" method="POST" action="{{ route('organizations.destroy', $o) }}" data-name="{{ $o->name }}" onsubmit="return confirm('Delete the organization \u201c' + this.dataset.name + '\u201d?\n\nIts clients and staff will be kept but will no longer belong to any organization. Its tickets are NOT deleted.\n\nThis cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-secondary">No organizations yet. Use "Add an organization".</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
