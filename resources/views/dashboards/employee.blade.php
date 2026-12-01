@extends('layouts.crm')
@section('title', 'Dashboard')
@section('content')
@php
    $workSession = auth()->user()->activitySessions()->whereDate('work_started_at', today())->latest('work_started_at')->first();
    $workAction = ! $workSession || $workSession->ended_at ? 'start' : ($workSession->work_state === 'on_break' ? 'resume' : null);
    $workLabel = $workAction === 'resume' ? 'Resume Work' : 'Start Work';
@endphp
<div class="dashboard-page">
    <div class="dashboard-intro"><div><div class="eyebrow">YOUR SALES WORKSPACE</div><h2>Good {{ now()->hour < 12 ? 'morning' : 'afternoon' }}, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">&#10022;</span></h2><p>Everything you need to stay on top of your work.</p></div><div class="d-flex flex-wrap gap-2 align-items-center">
        @if($workAction)<button type="button" class="button-primary" data-dashboard-work-action="{{ $workAction }}"><i class="bi bi-play-circle"></i> {{ $workLabel }}</button>
        @else
            <span class="status-badge" style="--status-color: {{ $workSession->work_state === 'on_break' ? '#f59e0b' : '#16a34a' }}">{{ $workSession->work_state === 'on_break' ? 'On Break' : 'Working' }}</span>
            @if($workSession->work_state === 'on_break')<button type="button" class="button-primary" data-dashboard-work-action="resume"><i class="bi bi-play-circle"></i> Resume Work</button>
            @else<button type="button" class="button-secondary" data-dashboard-work-action="break"><i class="bi bi-cup-hot"></i> Start Break</button>@endif
            <button type="button" class="button-secondary" data-dashboard-work-action="end"><i class="bi bi-stop-circle"></i> End Work</button>
        @endif
        {{-- <a href="{{ route('my-activity') }}" class="button-secondary"><i class="bi bi-clock-history"></i> My Activity</a> --}}
        @if($canViewData)<a href="{{ route('data.index') }}" class="button-secondary"><i class="bi bi-person-lines-fill"></i> Open my data</a>@endif
        @if(auth()->user()->hasPermission('calls'))<a href="{{ route('calls.index') }}" class="button-secondary"><i class="bi bi-telephone"></i> Open calls</a>@endif
    </div></div>
    @if($canViewData)
        <div class="metrics-grid metrics-grid-team">
            <article class="metric-card"><div class="metric-top"><span class="metric-icon violet"><i class="bi bi-person-lines-fill"></i></span><span class="metric-chip">Assigned to you</span></div><div class="metric-label">My lead records</div><div class="metric-value">{{ number_format($myData) }}</div><div class="metric-note">Your current sales workspace</div></article>
            <article class="metric-card"><div class="metric-top"><span class="metric-icon mint"><i class="bi bi-check2-circle"></i></span><span class="metric-chip">Progress</span></div><div class="metric-label">Qualified leads</div><div class="metric-value">{{ number_format($myStatuses->where('data_type', 'Qualified Leads')->sum('total')) }}</div><div class="metric-note">Records marked qualified</div></article>
            <article class="metric-card"><div class="metric-top"><span class="metric-icon amber"><i class="bi bi-calendar-event"></i></span><span class="metric-chip">This month</span></div><div class="metric-label">New records</div><div class="metric-value">{{ number_format($myDataThisMonth) }}</div><div class="metric-note">Recently added to your list</div></article>
        </div>
        <div class="dashboard-panels">
            <section class="panel activity-panel"><div class="panel-heading"><div><h3>My recent leads</h3><p>Recently assigned or updated records</p></div><a href="{{ route('data.index') }}" class="text-link">View all <i class="bi bi-arrow-up-right"></i></a></div>
                @if($myRecentData->isNotEmpty())<div class="activity-table-wrap"><table class="activity-table"><thead><tr><th>Business</th><th>Industry</th><th>Status</th><th>Last updated</th></tr></thead><tbody>@foreach($myRecentData as $record)@php $statusColor = \App\Models\Data::DATA_TYPE_COLORS[$record->data_type] ?? '#94a3b8'; @endphp<tr><td><div class="business-cell"><span class="business-avatar">{{ strtoupper(substr($record->business_name ?: 'B', 0, 1)) }}</span><span><strong>{{ $record->business_name ?: 'Unnamed business' }}</strong><small>{{ $record->contact_name ?: 'No contact added' }}</small></span></div></td><td>{{ $record->industry?->name ?? '—' }}</td><td><span class="status-badge" style="--status-color: {{ $statusColor }}">{{ $record->data_type ?: 'New' }}</span></td><td>{{ $record->updated_at?->diffForHumans() ?? '—' }}</td></tr>@endforeach</tbody></table></div>@else<div class="empty-state"><span><i class="bi bi-inbox"></i></span><strong>Your next opportunity starts here</strong><p>Lead records assigned to you will appear in this workspace.</p><a href="{{ route('data.index') }}" class="button-secondary">Open my data <i class="bi bi-arrow-right"></i></a></div>@endif
            </section>
            <aside class="panel breakdown-panel"><div class="panel-heading"><div><h3>My lead status</h3><p>A snapshot of your pipeline</p></div><span class="panel-menu"><i class="bi bi-three-dots"></i></span></div>@if($myStatuses->isNotEmpty())<div class="status-summary"><div><strong>{{ number_format($myData) }}</strong><span>total records</span></div><div class="donut-chart" style="--chart-value: {{ min(100, $myStatuses->first()->total / $myStatusTotal * 100) }}%"><span>{{ number_format($myStatuses->first()->total / $myStatusTotal * 100) }}<small>%</small></span></div></div><div class="status-list">@foreach($myStatuses as $status)@php $statusColor = \App\Models\Data::DATA_TYPE_COLORS[$status->data_type] ?? '#94a3b8'; @endphp<div class="status-row"><span class="status-name"><i style="--status-color: {{ $statusColor }}"></i>{{ $status->data_type }}</span><span class="status-total">{{ number_format($status->total) }}</span><span class="status-percent">{{ number_format($status->total / $myStatusTotal * 100) }}%</span></div>@endforeach</div>@else<div class="empty-chart"><div class="chart-placeholder"><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div><p>Your lead status insights will appear here.</p></div>@endif<a href="{{ route('data.index') }}" class="panel-footer-link">Open lead workspace <i class="bi bi-arrow-right"></i></a></aside>
        </div>
    @else
        <div class="welcome-panel"><div class="welcome-art"><span class="art-orbit orbit-one"></span><span class="art-orbit orbit-two"></span><span class="art-spark spark-one">&#10022;</span><span class="art-spark spark-two">&#10023;</span><div class="art-card"><i class="bi bi-graph-up-arrow"></i><span>Your next win<br>starts here.</span><i class="bi bi-arrow-up-right"></i></div></div><div class="welcome-copy"><span class="welcome-pill"><i class="bi bi-stars"></i> READY WHEN YOU ARE</span><h3>Your workspace is ready to go.</h3><p>Your team controls which CRM tools are available here. When your workspace is set up, your assigned records and updates will appear on this dashboard.</p><div class="welcome-next"><i class="bi bi-lightning-charge"></i><span><strong>Need a hand?</strong><small>Reach out to your team leader to get started.</small></span></div></div></div>
    @endif
    <div class="dashboard-footnote"><span><i class="bi bi-shield-check"></i> Your workspace is up to date</span><span>Updated {{ now()->format('M j, Y - g:i A') }}</span></div>
</div>
<script>
document.querySelectorAll('[data-dashboard-work-action]').forEach(button => button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        const response = await fetch(@json(route('employee-activity.state')), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
            body: JSON.stringify({ action: button.dataset.dashboardWorkAction })
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not update your work status.');
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
        button.disabled = false;
    }
}));
</script>
@endsection
