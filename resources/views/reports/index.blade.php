@extends('layouts.crm')

@section('title', 'Employee Reports')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><div class="text-uppercase small fw-semibold text-primary mb-1">{{ $reportScope }} Reporting</div><h1 class="h3 mb-1">{{ $reportScope === 'Your activity' ? 'My Performance' : 'Employee Performance' }}</h1><p class="text-secondary mb-0">Lead assignments, qualified conversions, calls, and notes {{ $reportScope === 'Organization-wide' ? 'by employee.' : ($reportScope === 'Your team' ? 'for you and your team.' : 'for your account.') }}</p></div>
        <span class="badge text-bg-light border">{{ number_format($employees->count()) }} {{ $reportScope === 'Your activity' ? 'account' : 'employees' }}</span>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['Assigned leads', $totals['assigned'], 'bi-inbox'],
            ['Qualified conversions', $totals['converted'], 'bi-check2-circle'],
            ['Calls logged', $totals['calls'], 'bi-telephone'],
            ['Notes added', $totals['notes'], 'bi-sticky'],
        ] as [$label, $value, $icon])
            <div class="col-12 col-sm-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3"><span class="rounded-3 bg-primary-subtle text-primary p-3"><i class="bi {{ $icon }} fs-5"></i></span><div><div class="small text-secondary">{{ $label }}</div><div class="fs-4 fw-bold">{{ number_format($value) }}</div></div></div></div></div>
        @endforeach
    </div>

    @if($employees->isEmpty())
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-secondary py-5">No employee accounts found.</div></div>
    @else
        <div class="row g-3">
            @foreach($employees as $employee)
                <div class="col-12 col-lg-6 col-xxl-4">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div><h2 class="h5 mb-1">{{ $employee->name }}</h2><div class="small text-secondary">{{ $employee->employee_id ?: 'No employee ID' }} · {{ $employee->designation ?: 'No designation' }}</div><div class="small text-secondary mt-1">{{ $employee->teams->pluck('name')->unique()->join(', ') ?: 'Unassigned' }}</div></div>
                                <span class="badge {{ $employee->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->is_active ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <div class="row g-2 text-center">
                                <div class="col-6"><div class="rounded-3 bg-light p-3 h-100"><div class="small text-secondary">Assigned leads</div><div class="fs-4 fw-bold">{{ number_format($employee->assigned_leads_count) }}</div></div></div>
                                <div class="col-6"><div class="rounded-3 bg-light p-3 h-100"><div class="small text-secondary">Qualified</div><div class="fs-4 fw-bold text-success">{{ number_format($employee->converted_leads_count) }}</div><div class="small text-secondary">{{ number_format($employee->conversion_rate, 1) }}% conversion</div></div></div>
                                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-secondary">Worked</div><strong>{{ number_format($employee->worked_leads_count) }}</strong></div></div>
                                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-secondary">Calls</div><strong>{{ number_format($employee->calls_count) }}</strong></div></div>
                                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-secondary">Notes</div><strong>{{ number_format($employee->notes_count) }}</strong></div></div>
                            </div>
                            @if($employee->lead_status_totals->isNotEmpty())
                                <div class="mt-3 pt-3 border-top"><div class="small fw-semibold text-secondary mb-2">Assigned lead status</div><div class="d-flex flex-wrap gap-2">
                                    @foreach($employee->lead_status_totals as $status)
                                        @php($statusName = $status->status_name)
                                        <span class="badge text-bg-light border">{{ $statusName }}: {{ number_format($status->total) }}</span>
                                    @endforeach
                                </div></div>
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
