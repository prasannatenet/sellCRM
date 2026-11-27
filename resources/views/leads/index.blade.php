@extends('layouts.crm')
@section('title', 'Leads')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 mb-1">Leads</h2>
        <p class="text-secondary mb-0">{{ auth()->user()->isSuperAdmin() ? 'All imported leads' : 'Leads assigned to you' }}</p>
    </div>
    @if(auth()->user()->hasPermission('imports'))
        <a href="{{ route('leads.imports.index') }}" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Import CSV</a>
    @endif
</div>
<form method="GET" action="{{ route('leads.index') }}" class="crm-card p-3 mb-3 d-flex align-items-end gap-2">
    <div>
        <label class="form-label mb-1" for="month-filter">Filter by lead month</label>
        <input class="form-control" type="month" id="month-filter" name="month" value="{{ $selectedMonth }}">
    </div>
    <button class="btn btn-primary">Show month</button>
    @if($selectedMonth)
        <a class="btn btn-light" href="{{ route('leads.index') }}">All months</a>
    @endif
</form>
<div class="crm-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Business</th><th>Industry</th><th>Lead Month</th><th>Contact</th><th>Phone</th><th>Business Number</th><th>Email</th><th>Lead Type</th><th>Meeting Dates</th><th>Owner</th></tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td><strong>{{ $lead->business_name }}</strong></td>
                        <td>{{ $lead->industry?->name ?? 'Unassigned' }}</td>
                        <td>{{ $lead->lead_month?->format('F Y') ?? '—' }}</td>
                        <td>{{ $lead->contact_name ?: '—' }}</td>
                        <td>{{ $lead->phone_number ?: '—' }}</td>
                        <td>{{ $lead->business_number ?: '—' }}</td>
                        <td>{{ $lead->email ?: '—' }}</td>
                        <td>{{ $lead->lead_type ?: '—' }}</td>
                        <td>
                            @if($lead->meeting_start_date || $lead->meeting_due_date || $lead->meeting_date)
                                @if($lead->meeting_start_date)
                                    Start: {{ $lead->meeting_start_date->format('Y-m-d') }}
                                @endif
                                @if($lead->meeting_due_date)
                                    {{ $lead->meeting_start_date ? ' · ' : '' }}Due: {{ $lead->meeting_due_date->format('Y-m-d') }}
                                @endif
                                @if($lead->meeting_date)
                                    {{ $lead->meeting_start_date || $lead->meeting_due_date ? ' · ' : '' }}
                                    {{ $lead->meeting_date->format('Y-m-d') }}
                                    {{ $lead->meeting_start ? substr($lead->meeting_start, 0, 5) : '' }}
                                    {{ $lead->meeting_end ? '– '.substr($lead->meeting_end, 0, 5) : '' }}
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $lead->owner?->name ?? 'Unassigned' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center py-5 text-secondary">No leads found for this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $leads->links() }}</div>
@endsection
