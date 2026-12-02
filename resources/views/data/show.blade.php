@extends('layouts.crm')
@section('title', 'Data Details')
@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">{{ $dataRecord->business_name ?: 'Data details' }}</h2>
        <p class="text-secondary mb-0">{{ $dataRecord->industry?->name ?? 'Unassigned industry' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('data.edit', $dataRecord) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i> Edit data</a>
        @endif
        <a href="{{ route('data.index', ['month' => $dataRecord->data_month?->format('Y-m') ?? 'unassigned']) }}" class="btn btn-light">
            <i class="bi bi-arrow-left me-1"></i> Back to data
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
                <dt class="col-sm-5 text-secondary">Business name</dt><dd class="col-sm-7">{{ $dataRecord->business_name ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Business code</dt><dd class="col-sm-7"><code>{{ $dataRecord->business_code }}</code></dd>
                <dt class="col-sm-5 text-secondary">Industry</dt><dd class="col-sm-7">{{ $dataRecord->industry?->name ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Data month</dt><dd class="col-sm-7">{{ $dataRecord->data_month?->format('F Y') ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Owner</dt><dd class="col-sm-7">{{ $dataRecord->owner?->name ?? 'Unassigned' }}</dd>
                <dt class="col-sm-5 text-secondary">Data type</dt><dd class="col-sm-7">{{ $dataRecord->data_type ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Calling date</dt><dd class="col-sm-7">{{ $dataRecord->calling_date?->format('Y-m-d') ?? '-' }}</dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Contact details</h3>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Contact name</dt><dd class="col-sm-7">{{ $dataRecord->contact_name ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Phone number</dt><dd class="col-sm-7">{{ $dataRecord->phone_number ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Business number</dt><dd class="col-sm-7">{{ $dataRecord->business_number ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Email</dt><dd class="col-sm-7 text-break">{{ $dataRecord->email ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Website</dt><dd class="col-sm-7 text-break">{{ $dataRecord->website ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">LinkedIn</dt><dd class="col-sm-7 text-break">{{ $dataRecord->linkedin_url ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Facebook</dt><dd class="col-sm-7 text-break">{{ $dataRecord->facebook ?: '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Instagram</dt><dd class="col-sm-7 text-break">{{ $dataRecord->instagram ?: '-' }}</dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="crm-card p-4 h-100">
            <h3 class="h6 mb-3">Meeting</h3>
            <dl class="row mb-0">
                <dt class="col-sm-5 text-secondary">Meeting start date</dt><dd class="col-sm-7">{{ $dataRecord->meeting_start_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Meeting due date</dt><dd class="col-sm-7">{{ $dataRecord->meeting_due_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Legacy meeting date</dt><dd class="col-sm-7">{{ $dataRecord->meeting_date?->format('Y-m-d') ?? '-' }}</dd>
                <dt class="col-sm-5 text-secondary">Meeting time</dt>
                <dd class="col-sm-7">
                    @if($dataRecord->meeting_start || $dataRecord->meeting_end)
                        {{ $dataRecord->meeting_start ? substr($dataRecord->meeting_start, 0, 5) : '-' }} to {{ $dataRecord->meeting_end ? substr($dataRecord->meeting_end, 0, 5) : '-' }}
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
            <div class="text-break" style="white-space: pre-wrap">{{ $dataRecord->notes ?: 'No notes for this data record.' }}</div>
        </section>
    </div>
</div>
@if($canViewLeadTimeline)
<section class="crm-card p-4 mt-3">
    <div class="mb-3">
        <h3 class="h6 mb-1">Lead assignment and transfer history</h3>
        <p class="small text-secondary mb-0">Who assigned or shared this lead, who received it, and when.</p>
    </div>
    @if($leadTimeline->isEmpty())
        <div class="alert alert-info mb-0">No tracked assignment or transfer events are available yet. Current owner: {{ $dataRecord->owner?->name ?? 'Unassigned' }}. The original assignment date was not recorded for older leads.</div>
    @else
        @unless($leadTimeline->contains('event_type', 'lead_assigned'))
            <div class="alert alert-info">Current owner: {{ $dataRecord->owner?->name ?? 'Unassigned' }}. Assignment history from before tracking was enabled is unavailable.</div>
        @endunless
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Date and time</th><th>Action</th><th>From</th><th>To</th><th>Recorded by</th></tr></thead>
                <tbody>
                    @foreach($leadTimeline as $activity)
                        @php($activityLabel = match ($activity->event_type) {
                            'lead_assigned' => 'Assigned / transferred',
                            'lead_shared' => 'Shared',
                            'lead_share_requested' => 'Share approval requested',
                            'lead_type' => 'Lead type changed',
                            'call' => 'Call logged',
                            'note' => 'Note added',
                            default => str($activity->event_type)->replace('_', ' ')->title()->toString(),
                        })
                        <tr>
                            <td class="text-nowrap">{{ $activity->occurred_at->format('M j, Y g:i A') }}</td>
                            <td>{{ $activityLabel }}</td>
                            <td>{{ $activity->source?->name ?? '—' }}</td>
                            <td>{{ $activity->recipient?->name ?? '—' }}</td>
                            <td>{{ $activity->user?->name ?? 'Former user' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endif
@if($canViewCallHistory)
<section class="crm-card p-4 mt-3">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="h6 mb-1">Call history</h3>
            <p class="small text-secondary mb-0">{{ $dataRecord->callLogs->count() }} {{ \Illuminate\Support\Str::plural('call attempt', $dataRecord->callLogs->count()) }} recorded from this CRM.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Call time</th><th>Number</th><th>Logged by</th><th>Project quotation</th><th>Client amount</th></tr></thead>
            <tbody>
                @forelse($dataRecord->callLogs as $callLog)
                    <tr>
                        <td>{{ $callLog->called_at->format('M j, Y g:i:s A') }}</td>
                        <td>{{ $callLog->phone_number }}</td>
                        <td>{{ $callLog->user?->name ?? 'Former user' }}</td>
                        <td>{{ $callLog->project_quotation ?: '—' }}</td>
                        <td>{{ $callLog->client_amount !== null ? number_format((float) $callLog->client_amount, 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">No calls have been started from this CRM yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
