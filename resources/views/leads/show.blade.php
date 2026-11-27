@extends('layouts.crm')
@section('title', 'Lead Details')
@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">{{ $lead->business_name ?: 'Lead details' }}</h2>
        <p class="text-secondary mb-0">{{ $lead->industry?->name ?? 'Unassigned industry' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('leads.edit', $lead) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i> Edit lead</a>
        @endif
        <a href="{{ route('leads.index', ['month' => $lead->lead_month?->format('Y-m') ?? 'unassigned']) }}" class="btn btn-light">
            <i class="bi bi-arrow-left me-1"></i> Back to leads
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Business and assignment</h3>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Business name</dt><dd class="col-sm-7">{{ $lead->business_name ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Industry</dt><dd class="col-sm-7">{{ $lead->industry?->name ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Lead month</dt><dd class="col-sm-7">{{ $lead->lead_month?->format('F Y') ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Owner</dt><dd class="col-sm-7">{{ $lead->owner?->name ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Lead type</dt><dd class="col-sm-7">{{ $lead->lead_type ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Calling date</dt><dd class="col-sm-7">{{ $lead->calling_date?->format('Y-m-d') ?? '-' }}</dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Contact details</h3>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Contact name</dt><dd class="col-sm-7">{{ $lead->contact_name ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Phone number</dt><dd class="col-sm-7">{{ $lead->phone_number ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Business number</dt><dd class="col-sm-7">{{ $lead->business_number ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Email</dt><dd class="col-sm-7 text-break">{{ $lead->email ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Website</dt><dd class="col-sm-7 text-break">{{ $lead->website ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">LinkedIn</dt><dd class="col-sm-7 text-break">{{ $lead->linkedin_url ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Facebook</dt><dd class="col-sm-7 text-break">{{ $lead->facebook ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Instagram</dt><dd class="col-sm-7 text-break">{{ $lead->instagram ?: '-' }}</dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Meeting</h3>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Meeting start date</dt><dd class="col-sm-7">{{ $lead->meeting_start_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Meeting due date</dt><dd class="col-sm-7">{{ $lead->meeting_due_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Legacy meeting date</dt><dd class="col-sm-7">{{ $lead->meeting_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Meeting time</dt>
                <dd class="col-sm-7">
                    @if($lead->meeting_start || $lead->meeting_end)
                        {{ $lead->meeting_start ? substr($lead->meeting_start, 0, 5) : '-' }} to {{ $lead->meeting_end ? substr($lead->meeting_end, 0, 5) : '-' }}
                    @else
                        -
                    @endif
                </dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Notes</h3>
            <div class="text-break" style="white-space: pre-wrap">{{ $lead->notes ?: 'No notes for this lead.' }}</div>
        </section>
    </div>
</div>
@endsection
