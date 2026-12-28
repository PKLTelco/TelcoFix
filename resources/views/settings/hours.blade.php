@extends('layouts.app')
@section('title', 'Business hours')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    <h1 class="h4">Business hours</h1>
    <p class="text-secondary">SLA plans set to "business hours only" count just the time below, and skip closed days and holidays. Times use the server time zone ({{ config('app.timezone') }}). Tickets that already exist keep their due time.</p>

    <form class="card mb-4" method="POST" action="{{ route('settings.hours.update') }}">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Day</th><th>Open</th><th>Opens</th><th>Closes</th></tr></thead>
                <tbody>
                @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                    @php $row = $hours[$d] ?? null; $day = \App\Models\BusinessHour::DAYS[$d]; @endphp
                    <tr>
                        <td>{{ $day }}</td>
                        <td><div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="open{{ $d }}" name="days[{{ $d }}][is_open]" value="1" @checked($row?->is_open)><label class="form-check-label" for="open{{ $d }}">Open</label></div></td>
                        <td><input type="time" class="form-control form-control-sm" style="width:140px" name="days[{{ $d }}][opens_at]" value="{{ substr((string) $row?->opens_at, 0, 5) }}" aria-label="{{ $day }} opens"></td>
                        <td><input type="time" class="form-control form-control-sm" style="width:140px" name="days[{{ $d }}][closes_at]" value="{{ substr((string) $row?->closes_at, 0, 5) }}" aria-label="{{ $day }} closes"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body">
            @if ($errors->has('hours'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('hours') }}</div>@endif
            <button class="btn btn-primary" type="submit">Save business hours</button>
        </div>
    </form>

    <div class="card"><div class="card-body">
        <h2 class="h6">Holidays and closed days</h2>
        <ul class="list-group list-group-flush mb-3">
            @forelse ($holidays as $h)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <span>{{ \Illuminate\Support\Carbon::parse($h->date)->format('D, M j, Y') }} &middot; {{ $h->name }}</span>
                    <form method="POST" action="{{ route('settings.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" type="submit">Remove</button></form>
                </li>
            @empty
                <li class="list-group-item text-secondary px-0">No holidays added.</li>
            @endforelse
        </ul>
        <form class="row g-3 align-items-end" method="POST" action="{{ route('settings.holidays.store') }}">
            @csrf
            <div class="col-md-3"><label for="hdate" class="form-label">Date</label><input id="hdate" name="date" type="date" class="form-control" required></div>
            <div class="col-md-6"><label for="hname" class="form-label">Name</label><input id="hname" name="name" class="form-control" required></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Add holiday</button></div>
        </form>
        @if (! $errors->has('hours')) <div class="mt-3">@include('partials.error')</div> @endif
    </div></div>
</div>
@endsection
