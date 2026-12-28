@extends('layouts.app')
@section('title', 'Add an SLA plan')
@section('content')
@include('partials.settings-tabs')
<div class="pt-3">
    @include('partials.section-tabs', ['tabs' => [['SLA plans', 'settings.sla.index', ['settings.sla.index']], ['Add an SLA plan', 'settings.sla.create', ['settings.sla.create']]]])
    <form class="card" method="POST" action="{{ route('settings.sla.store') }}">
        @csrf
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Add an SLA plan</h1>
            <div class="row g-3">
                <div class="col-md-6"><label for="sla_name" class="form-label">Name</label><input id="sla_name" name="name" class="form-control" required></div>
                <div class="col-md-6"><label for="grace_hours" class="form-label">Hours until due</label><input id="grace_hours" name="grace_hours" type="number" min="1" max="8760" class="form-control" required></div>
                <div class="col-12">
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="use_bh" name="use_business_hours" value="1"><label class="form-check-label" for="use_bh">Count business hours only</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="is_def" name="is_default" value="1"><label class="form-check-label" for="is_def">Make this the default plan</label></div>
                </div>
            </div>
            @include('partials.error')
            <button class="btn btn-primary mt-3" type="submit">Add SLA plan</button>
        </div>
    </form>
</div>
@endsection
