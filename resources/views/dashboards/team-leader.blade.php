@extends('layouts.crm')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-page">
    <div class="dashboard-intro">
        <div>
            <div class="eyebrow">YOUR TEAM WORKSPACE</div>
            <h2>Welcome back, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">&#10022;</span></h2>
            <p>A clear view of your allocated data and team workspace.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($canViewData)
                <a href="{{ route('data.index') }}" class="button-primary"><i class="bi bi-person-lines-fill"></i> My allocated data</a>
            @endif
            @if(auth()->user()->hasPermission('calls'))
                <a href="{{ route('calls.index') }}" class="button-secondary"><i class="bi bi-telephone"></i> Open calls</a>
            @endif
            @if($canViewTeamWorkspace && $teams->isNotEmpty())
                <a href="{{ route('my-team.index') }}" class="{{ $canViewData ? 'button-secondary' : 'button-primary' }}">
                    <i class="bi bi-people"></i> View my team
                </a>
            @endif
        </div>
    </div>
    <div class="metrics-grid metrics-grid-team">
        @if($canViewTeamWorkspace)
            <article class="metric-card"><div class="metric-top"><span class="metric-icon violet"><i class="bi bi-diagram-3"></i></span><span class="metric-chip">Your workspace</span></div><div class="metric-label">Teams you lead</div><div class="metric-value">{{ number_format($teams->count()) }}</div><div class="metric-note">Active teams with members</div></article>
            <article class="metric-card"><div class="metric-top"><span class="metric-icon mint"><i class="bi bi-people"></i></span><span class="metric-chip">Across your teams</span></div><div class="metric-label">Active team members</div><div class="metric-value">{{ number_format($teams->sum('active_team_members_count')) }}</div><div class="metric-note">Colleagues ready to collaborate</div></article>
        @endif
        @if($canViewData)
            <article class="metric-card">
                <div class="metric-top"><span class="metric-icon rose"><i class="bi bi-person-lines-fill"></i></span><span class="metric-chip">Assigned to you</span></div>
                <div class="metric-label">My allocated data</div>
                <div class="metric-value">{{ number_format($myDataCount) }}</div>
                <div class="metric-note">Records assigned directly to you</div>
            </article>
        @endif
    </div>
    <div class="dashboard-panels">
        @if($canViewTeamWorkspace)
            <section class="panel activity-panel"><div class="panel-heading"><div><h3>Team members</h3><p>People in the teams you lead</p></div><a href="{{ route('my-team.index') }}" class="text-link">View team <i class="bi bi-arrow-up-right"></i></a></div>
                @if($members->isNotEmpty())<div class="member-list">@foreach($members->take(6) as $member)<div class="member-row"><span class="member-avatar">{{ strtoupper(substr($member->name, 0, 1)) }}</span><span class="member-info"><strong>{{ $member->name }}</strong><small>{{ $member->designation ?: 'Team member' }}</small></span><span class="online-indicator">Active</span></div>@endforeach</div>@else<div class="empty-state"><span><i class="bi bi-people"></i></span><strong>Your team space is ready</strong><p>Team members will appear here when they are added to your workspace.</p></div>@endif
            </section>
        @endif
        <aside class="panel breakdown-panel"><div class="panel-heading"><div><h3>Workspace access</h3><p>Your available CRM tools</p></div><span class="panel-menu"><i class="bi bi-shield-lock"></i></span></div><div class="access-list">@if($canViewTeamWorkspace)<div><span class="access-icon"><i class="bi bi-grid"></i></span><span><strong>Team workspace</strong><small>People and team details</small></span><i class="bi bi-check-circle-fill access-check"></i></div>@endif @if($canViewData)<div><span class="access-icon"><i class="bi bi-person-lines-fill"></i></span><span><strong>My allocated data</strong><small>Your own records and data folders</small></span><i class="bi bi-check-circle-fill access-check"></i></div>@endif</div>@if($canViewTeamWorkspace)<a href="{{ route('my-team.index') }}" class="panel-footer-link">Open team workspace <i class="bi bi-arrow-right"></i></a>@endif</aside>
    </div>
    @if($canViewData)
        <section class="panel team-recent-panel">
            <div class="panel-heading">
                <div><h3>My allocated data</h3><p>Recently assigned or updated records</p></div>
                <a href="{{ route('data.index') }}" class="text-link">Open data page <i class="bi bi-arrow-up-right"></i></a>
            </div>
            @if($myRecentData->isNotEmpty())
                <div class="activity-table-wrap">
                    <table class="activity-table">
                        <thead><tr><th>Business</th><th>Industry</th><th>Last updated</th></tr></thead>
                        <tbody>
                            @foreach($myRecentData as $record)
                                <tr>
                                    <td>
                                        <div class="business-cell">
                                            <span class="business-avatar">{{ strtoupper(substr($record->business_name ?: 'B', 0, 1)) }}</span>
                                            <span><strong>{{ $record->business_name ?: 'Unnamed business' }}</strong><small>{{ $record->contact_name ?: 'No contact added' }}</small></span>
                                        </div>
                                    </td>
                                    <td>{{ $record->industry?->name ?? '—' }}</td>
                                    <td>{{ $record->updated_at?->diffForHumans() ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state"><span><i class="bi bi-inbox"></i></span><strong>No data assigned yet</strong><p>Data assigned to you by your Admin or head will appear here.</p></div>
            @endif
        </section>
    @endif
    <div class="dashboard-footnote"><span><i class="bi bi-shield-check"></i> Your workspace is up to date</span><span>Updated {{ now()->format('M j, Y - g:i A') }}</span></div>
</div>
@endsection
