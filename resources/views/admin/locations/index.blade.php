@extends('layouts.crm')
@section('title', 'Lead Locations')
@section('content')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="mb-4">
    <h2 class="h4 mb-1">Lead Locations</h2>
    <p class="text-secondary mb-0">Create countries first, then add their states and cities.</p>
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="crm-card p-4 h-100">
            <h3 class="h5 mb-3">Add Country</h3>
            <form method="POST" action="{{ route('admin.locations.countries.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="country-name">Country Name</label>
                    <input class="form-control" id="country-name" name="name" value="{{ old('name') }}" required maxlength="100">
                </div>
                <button class="btn btn-primary">Add Country</button>
            </form>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="crm-card p-4 h-100">
            <h3 class="h5 mb-3">Add State</h3>
            <form method="POST" action="{{ route('admin.locations.states.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="state-country">Country</label>
                    <select class="form-select" id="state-country" name="country_id" required>
                        <option value="">Select country</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" {{ old('country_id') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="state-name">State Name</label>
                    <input class="form-control" id="state-name" name="name" value="{{ old('name') }}" required maxlength="100">
                </div>
                <button class="btn btn-primary" @disabled($countries->isEmpty())>Add State</button>
                @if($countries->isEmpty())
                    <div class="form-text mt-2">Create a country before adding a state.</div>
                @endif
            </form>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="crm-card p-4 h-100">
            <h3 class="h5 mb-3">Add City</h3>
            <form method="POST" action="{{ route('admin.locations.cities.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="city-state">State</label>
                    <select class="form-select" id="city-state" name="state_id" required>
                        <option value="">Select state</option>
                        @foreach($countries as $country)
                            @if($country->states->isNotEmpty())
                                <optgroup label="{{ $country->name }}">
                                    @foreach($country->states as $state)
                                        <option value="{{ $state->id }}" {{ old('state_id') == $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="city-name">City Name</label>
                    <input class="form-control" id="city-name" name="name" value="{{ old('name') }}" required maxlength="100">
                </div>
                <button class="btn btn-primary" @disabled($countries->every(fn ($country) => $country->states->isEmpty()))>Add City</button>
                @if($countries->every(fn ($country) => $country->states->isEmpty()))
                    <div class="form-text mt-2">Create a state before adding a city.</div>
                @endif
            </form>
        </div>
    </div>
</div>
<div class="crm-card p-4">
    <h3 class="h5 mb-3">Country, State &amp; City List</h3>
    @forelse($countries as $country)
        <div class="border rounded p-3 {{ $loop->last ? '' : 'mb-3' }}">
            <h4 class="h6 mb-2"><i class="bi bi-globe2 me-1"></i>{{ $country->name }}</h4>
            @forelse($country->states as $state)
                <div class="ms-3 border-start ps-3 mt-2">
                    <div class="fw-semibold">{{ $state->name }}</div>
                    @if($state->cities->isNotEmpty())
                        <div class="small text-secondary mt-1">Cities: {{ $state->cities->pluck('name')->implode(', ') }}</div>
                    @else
                        <div class="small text-secondary mt-1">No cities added yet.</div>
                    @endif
                </div>
            @empty
                <p class="small text-secondary mb-0">No states added yet.</p>
            @endforelse
        </div>
    @empty
        <p class="text-secondary mb-0">No countries have been created yet.</p>
    @endforelse
</div>
@endsection
