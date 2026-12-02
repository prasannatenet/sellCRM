@extends('layouts.crm')
@section('title', 'Edit Data')
@section('content')
<div class="d-flex justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Edit data</h2>
        <p class="text-secondary mb-0">Update business, industry, contact, and meeting information.</p>
    </div>
    <a href="{{ route('data.show', $dataRecord) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Cancel</a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('data.update', $dataRecord) }}">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-6">
            <section class="crm-card p-4 h-100">
                <h3 class="h6 mb-3">Business and assignment</h3>
                <div class="mb-3"><label class="form-label">Unique code</label><div><code>{{ $dataRecord->business_code }}</code></div><div class="form-text">This code is permanent and cannot be changed.</div></div>
                <div class="mb-3">
                    <label for="business_name" class="form-label">Business name</label>
                    <input id="business_name" name="business_name" class="form-control" maxlength="255" value="{{ old('business_name', $dataRecord->business_name) }}">
                </div>
                <div class="mb-3">
                    <label for="industry_id" class="form-label">Industry</label>
                    <select id="industry_id" name="industry_id" class="form-select">
                        <option value="">Unassigned</option>
                        @foreach($industries as $industry)
                            <option value="{{ $industry->id }}" @selected((string) old('industry_id', $dataRecord->industry_id) === (string) $industry->id)>{{ $industry->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="data_month" class="form-label">Data month</label>
                    <input id="data_month" type="month" name="data_month" class="form-control" value="{{ old('data_month', $dataRecord->data_month?->format('Y-m')) }}">
                </div>
                <div class="mb-3">
                    <label for="data_type" class="form-label">Data type</label>
                    <input id="data_type" name="data_type" class="form-control" maxlength="255" value="{{ old('data_type', $dataRecord->data_type) }}">
                </div>
                <div>
                    <label for="calling_date" class="form-label">Calling date</label>
                    <input id="calling_date" type="date" name="calling_date" class="form-control" value="{{ old('calling_date', $dataRecord->calling_date?->format('Y-m-d')) }}">
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="crm-card p-4 h-100">
                <h3 class="h6 mb-3">Contact details</h3>
                <div class="mb-3">
                    <label for="contact_name" class="form-label">Contact name</label>
                    <input id="contact_name" name="contact_name" class="form-control" maxlength="150" value="{{ old('contact_name', $dataRecord->contact_name) }}">
                </div>
                <div class="mb-3">
                    <label for="phone_number" class="form-label">Phone number</label>
                    <input id="phone_number" name="phone_number" class="form-control" maxlength="50" value="{{ old('phone_number', $dataRecord->phone_number) }}">
                </div>
                <div class="mb-3">
                    <label for="business_number" class="form-label">Business number</label>
                    <input id="business_number" name="business_number" class="form-control" maxlength="50" value="{{ old('business_number', $dataRecord->business_number) }}">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" class="form-control" maxlength="255" value="{{ old('email', $dataRecord->email) }}">
                </div>
                <div class="mb-3">
                    <label for="website" class="form-label">Website</label>
                    <input id="website" name="website" class="form-control" maxlength="255" value="{{ old('website', $dataRecord->website) }}">
                </div>
                <div class="mb-3">
                    <label for="linkedin_url" class="form-label">LinkedIn URL</label>
                    <input id="linkedin_url" name="linkedin_url" class="form-control" maxlength="255" value="{{ old('linkedin_url', $dataRecord->linkedin_url) }}">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="facebook" class="form-label">Facebook</label>
                        <input id="facebook" name="facebook" class="form-control" maxlength="255" value="{{ old('facebook', $dataRecord->facebook) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="instagram" class="form-label">Instagram</label>
                        <input id="instagram" name="instagram" class="form-control" maxlength="255" value="{{ old('instagram', $dataRecord->instagram) }}">
                    </div>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="crm-card p-4 h-100">
                <h3 class="h6 mb-3">Meeting details</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="meeting_start_date" class="form-label">Meeting start date</label>
                        <input id="meeting_start_date" type="date" name="meeting_start_date" class="form-control" value="{{ old('meeting_start_date', $dataRecord->meeting_start_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="meeting_due_date" class="form-label">Meeting due date</label>
                        <input id="meeting_due_date" type="date" name="meeting_due_date" class="form-control" value="{{ old('meeting_due_date', $dataRecord->meeting_due_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="meeting_date" class="form-label">Legacy meeting date</label>
                        <input id="meeting_date" type="date" name="meeting_date" class="form-control" value="{{ old('meeting_date', $dataRecord->meeting_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label for="meeting_start" class="form-label">Start time</label>
                        <input id="meeting_start" type="time" name="meeting_start" class="form-control" value="{{ old('meeting_start', $dataRecord->meeting_start ? substr($dataRecord->meeting_start, 0, 5) : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label for="meeting_end" class="form-label">End time</label>
                        <input id="meeting_end" type="time" name="meeting_end" class="form-control" value="{{ old('meeting_end', $dataRecord->meeting_end ? substr($dataRecord->meeting_end, 0, 5) : '') }}">
                    </div>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="crm-card p-4 h-100">
                <h3 class="h6 mb-3">Notes</h3>
                <label for="notes" class="form-label">Data notes</label>
                <textarea id="notes" name="notes" class="form-control" rows="8">{{ old('notes', $dataRecord->notes) }}</textarea>
            </section>
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
            <a href="{{ route('data.show', $dataRecord) }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Save changes</button>
        </div>
    </div>
</form>
@endsection
