@extends('layouts.crm')
@section('title', 'Data Imports')
@section('content')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if($importResult)
    <div class="alert alert-success">
        Imported {{ $importResult['imported_count'] }} of {{ $importResult['total_rows'] }} rows.
        Skipped {{ $importResult['duplicate_count'] }} duplicates and {{ $importResult['invalid_count'] }} rows with errors.
    </div>
    @if($importResult['issues'] !== [])
        <div class="crm-card p-4 mb-4">
            <h3 class="h6">Skipped rows (showing up to 50)</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>CSV Row</th><th>Business</th><th>Result</th><th>Details</th></tr></thead>
                    <tbody>
                        @foreach($importResult['issues'] as $issue)
                            <tr>
                                <td>{{ $issue['line'] }}</td>
                                <td>{{ $issue['business_name'] ?: '—' }}</td>
                                <td>{{ $issue['status'] }}</td>
                                <td>{{ implode(' ', $issue['errors']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
<div class="row g-4">
    <div class="col-lg-7">
        <div class="crm-card p-4">
            <h2 class="h4 mb-2">Upload Data from CSV</h2>
            <p class="text-secondary">Upload a CSV to auto-fill data records. You will review matched rows and errors before confirming.</p>
            <form method="POST" action="{{ route('data.imports.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="data-industry">Industry</label>
                    <select class="form-select" id="data-industry" name="industry_id" required>
                        <option value="">Select an industry</option>
                        @foreach($industries as $industry)
                            <option value="{{ $industry->id }}" {{ old('industry_id') == $industry->id ? 'selected' : '' }}>{{ $industry->name }}</option>
                        @endforeach
                    </select>
                    @if($industries->isEmpty())
                        <div class="form-text text-danger">No industries are configured. Add an industry before importing data.</div>
                    @else
                        <div class="form-text">Every row in this CSV will be stored in this industry folder.</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label" for="data-month">Data month</label>
                    <input class="form-control" type="text" id="data-month" value="{{ now()->format('F Y') }}" readonly disabled>
                    <div class="form-text">Set automatically to the current month when you preview the CSV.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="data-city">City</label>
                    <select class="form-select" id="data-city" name="city_id" required>
                        <option value="">Select a city</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" {{ old('city_id') == $city->id ? 'selected' : '' }}>
                                {{ $city->name }}, {{ $city->state->name }} ({{ $city->state->country->name }})
                            </option>
                        @endforeach
                    </select>
                    @if($cities->isEmpty())
                        <div class="form-text text-danger">No cities are configured. Ask an administrator to add a city before importing data.</div>
                    @else
                        <div class="form-text">All data in this CSV will be assigned to the selected city.</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label" for="data-csv">CSV File</label>
                    <input class="form-control" type="file" id="data-csv" name="file" accept=".csv,text/csv" required>
                    <div class="form-text">Maximum file size: 10 MB. Files may contain up to 5,000 data rows.</div>
                </div>
                <button class="btn btn-primary" @disabled($cities->isEmpty() || $industries->isEmpty())><i class="bi bi-eye me-1"></i> Preview CSV</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="crm-card p-4 h-100">
            <h3 class="h5 mb-3">CSV Columns</h3>
            <p class="small text-secondary mb-2">Headers are matched automatically. Headerless CSVs must use this column order. S.No is ignored and data fields may be blank.</p>
            <div class="small">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Order</th><th>CSV column</th></tr></thead>
                    <tbody>
                        <tr><td>1</td><td>Data Type (Industry type)</td></tr>
                        <tr><td>2</td><td>Calling Date</td></tr>
                        <tr><td>3</td><td>S.No</td></tr>
                        <tr><td>4</td><td>(F1) Business Name</td></tr>
                        <tr><td>5</td><td>(F2) Contact No</td></tr>
                        <tr><td>6</td><td>(F3) Business No</td></tr>
                        <tr><td>7</td><td>(F4) Contact Name</td></tr>
                        <tr><td>8</td><td>(F5) LinkedIn URL</td></tr>
                        <tr><td>9</td><td>(F6) Facebook Page</td></tr>
                        <tr><td>10</td><td>(F7) Instagram ID</td></tr>
                        <tr><td>11</td><td>(F8) Email ID</td></tr>
                        <tr><td>12</td><td>Data Status</td></tr>
                        <tr><td>13</td><td>Meeting (S) Date</td></tr>
                        <tr><td>14</td><td>Meeting (D) Date</td></tr>
                        <tr><td>15</td><td>Notes</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="small text-secondary mt-3">The selected industry and city are applied to every row. The month is set automatically when you preview the file.</div>
            <div class="small text-secondary mt-3">Imported data is assigned to your account. A row is skipped if either number matches an existing record’s phone or business number.</div>
        </div>
    </div>
</div>
@endsection
