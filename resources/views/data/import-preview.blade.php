@extends('layouts.crm')
@section('title', 'Preview Data Import')
@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="h4 mb-1">Review Data Import</h2>
        <p class="text-secondary mb-0">Industry: {{ $industryLabel }}. City: {{ $cityLabel }}. Data month: {{ $dataMonth }} (set automatically). Confirm to import ready rows; duplicates and invalid rows will be skipped.</p>
    </div>
    <a class="btn btn-light" href="{{ route('data.imports.index') }}">Back</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3"><div class="stat-card"><div class="text-secondary">CSV rows</div><div class="stat-value">{{ $preview['total_rows'] }}</div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="stat-card"><div class="text-secondary">Ready to import</div><div class="stat-value text-success">{{ $preview['valid_count'] }}</div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="stat-card"><div class="text-secondary">Duplicates</div><div class="stat-value text-warning">{{ $preview['duplicate_count'] }}</div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="stat-card"><div class="text-secondary">Needs attention</div><div class="stat-value text-danger">{{ $preview['invalid_count'] }}</div></div></div>
</div>
<div class="crm-card p-4">
    @if($preview['total_rows'] > 50)
        <p class="small text-secondary">Showing the first 50 of {{ $preview['total_rows'] }} rows. All rows will be checked on import.</p>
    @endif
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr>
                    <th>Row</th>
                    <th>Industry</th>
                    <th>Business</th>
                    <th>Contact No</th>
                    <th>Business No</th>
                    <th>Contact Name</th>
                    <th>LinkedIn URL</th>
                    <th>Facebook Page</th>
                    <th>Instagram ID</th>
                    <th>Email ID</th>
                    <th>Data Status</th>
                    <th>Calling Date</th>
                    <th>Meeting (S) Date</th>
                    <th>Meeting (D) Date</th>
                    <th>Notes</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($preview['rows'] as $row)
                    <tr>
                        <td>{{ $row['line'] }}</td>
                        <td>{{ $row['industry_type'] ?: '—' }}</td>
                        <td>{{ $row['business_name'] ?: '—' }}<div class="small text-secondary">Generated on import</div></td>
                        <td>{{ $row['phone_number'] ?: '—' }}</td>
                        <td>{{ $row['business_number'] ?: '—' }}</td>
                        <td>{{ $row['contact_name'] ?: '—' }}</td>
                        <td>{{ $row['linkedin_url'] ?: '—' }}</td>
                        <td>{{ $row['facebook'] ?: '—' }}</td>
                        <td>{{ $row['instagram'] ?: '—' }}</td>
                        <td>{{ $row['email'] ?: '—' }}</td>
                        <td>{{ $row['data_type'] ?: '—' }}</td>
                        <td>{{ $row['calling_date'] ?: '—' }}</td>
                        <td>{{ $row['meeting_start_date'] ?: '—' }}</td>
                        <td>{{ $row['meeting_due_date'] ?: '—' }}</td>
                        <td>{{ $row['notes'] ?: '—' }}</td>
                        <td>
                            <span class="badge {{ $row['status'] === 'Ready' ? 'text-bg-success' : ($row['status'] === 'Duplicate' ? 'text-bg-warning' : 'text-bg-danger') }}">{{ $row['status'] }}</span>
                            @if($row['errors'] !== [])
                                <div class="small text-danger mt-1">{{ implode(' ', $row['errors']) }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="16" class="text-center text-secondary py-4">The CSV has no data rows.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <form method="POST" action="{{ route('data.imports.cancel') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button class="btn btn-light">Cancel Import</button>
        </form>
        <form method="POST" action="{{ route('data.imports.confirm') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button class="btn btn-primary" @disabled($preview['valid_count'] === 0)>Import {{ $preview['valid_count'] }} data records</button>
        </form>
    </div>
</div>
@endsection
