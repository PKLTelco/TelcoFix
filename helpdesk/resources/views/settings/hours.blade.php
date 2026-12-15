@extends('layouts.app')
@section('title', 'Business hours')
@section('content')
<div class="wrap" style="max-width:1000px"><div class="main">
    @include('partials.settings-tabs')
    <h1 style="font-size:22px">Business hours</h1>
    <p class="mut" style="margin:0">SLA plans set to "business hours only" count just the time below, and skip closed days and holidays. Times use the server time zone ({{ config('app.timezone') }}). Tickets that already exist keep their due time.</p>

    <form class="card form" method="POST" action="{{ route('settings.hours.update') }}">
        @csrf @method('PUT')
        <div class="scroll">
            <table>
                <thead><tr><th>Day</th><th>Open</th><th>Opens</th><th>Closes</th></tr></thead>
                <tbody>
                @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                    @php $row = $hours[$d] ?? null; @endphp
                    <tr>
                        <td>{{ \App\Models\BusinessHour::DAYS[$d] }}</td>
                        <td><label class="inline"><input type="checkbox" name="days[{{ $d }}][is_open]" value="1" @checked($row?->is_open)> Open</label></td>
                        <td><input type="time" name="days[{{ $d }}][opens_at]" value="{{ substr((string) $row?->opens_at, 0, 5) }}" aria-label="{{ \App\Models\BusinessHour::DAYS[$d] }} opens" style="width:140px;min-height:36px"></td>
                        <td><input type="time" name="days[{{ $d }}][closes_at]" value="{{ substr((string) $row?->closes_at, 0, 5) }}" aria-label="{{ \App\Models\BusinessHour::DAYS[$d] }} closes" style="width:140px;min-height:36px"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($errors->has('hours'))<div class="err" role="alert">{{ $errors->first('hours') }}</div>@endif
        <div><button class="btn" type="submit">Save business hours</button></div>
    </form>

    <div class="card">
        <b>Holidays and closed days</b>
        <ul class="plain">
            @forelse ($holidays as $h)
                <li>
                    <span>{{ \Illuminate\Support\Carbon::parse($h->date)->format('D, M j, Y') }} &middot; {{ $h->name }}</span>
                    <form method="POST" action="{{ route('settings.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn alt small" type="submit">Remove</button></form>
                </li>
            @empty
                <li class="mut">No holidays added.</li>
            @endforelse
        </ul>
        <form class="row" method="POST" action="{{ route('settings.holidays.store') }}" style="margin-top:12px;align-items:flex-end">
            @csrf
            <div><label for="hdate">Date</label><input id="hdate" name="date" type="date" required style="width:180px"></div>
            <div class="grow"><label for="hname">Name</label><input id="hname" name="name" required></div>
            <button class="btn" type="submit">Add holiday</button>
        </form>
        @if (! $errors->has('hours')) @include('partials.error') @endif
    </div>
</div></div>
@endsection
