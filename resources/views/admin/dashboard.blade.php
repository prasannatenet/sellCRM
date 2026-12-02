@extends('layouts.crm')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-page">
    <div class="dashboard-intro">
        <div>
            <div class="eyebrow">YOUR BUSINESS AT A GLANCE</div>
            <h2>Good {{ now()->hour < 12 ? 'morning' : 'afternoon' }}, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h2>
            <p>Here’s what’s happening across your sales workspace today.</p>
        </div>
        <a href="{{ route('admin.teams.index') }}" class="button-primary"><i class="bi bi-diagram-3"></i> Manage teams</a>
    </div>

    @php
        $users = \App\Models\User::query();
        $totalUsers = (clone $users)->count();
        $activeUsers = (clone $users)->where('is_active', true)->count();
        $teamCount = \App\Models\Team::count();
        $dataCount = \App\Models\Data::count();
        $monthlyData = \App\Models\Data::query()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $recentData = \App\Models\Data::query()->with(['owner', 'industry'])->latest()->take(5)->get();
        $statuses = \App\Models\Data::query()->selectRaw('data_type, COUNT(*) as total')->whereNotNull('data_type')->groupBy('data_type')->orderByDesc('total')->take(4)->get();
        $statusTotal = max(1, $statuses->sum('total'));
        $qualifiedTypes = collect(array_keys(\App\Models\Data::DATA_TYPE_COLORS))
            ->filter(fn (string $type): bool => str_starts_with(mb_strtolower($type), 'qualified'))
            ->values();
        $convertedLeadsQuery = \App\Models\Data::query()->whereIn('data_type', $qualifiedTypes);
        $convertedLeadsCount = (clone $convertedLeadsQuery)->count();
        $recentConvertedLeads = (clone $convertedLeadsQuery)
            ->with(['owner', 'industry'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->take(5)
            ->get();
    @endphp

    <div class="metrics-grid">
        <article class="metric-card"><div class="metric-top"><span class="metric-icon violet"><i class="bi bi-people"></i></span><span class="metric-chip">All time</span></div><div class="metric-label">Total users</div><div class="metric-value">{{ number_format($totalUsers) }}</div><div class="metric-note">{{ number_format($activeUsers) }} active accounts</div></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon mint"><i class="bi bi-person-check"></i></span><span class="metric-chip positive"><i class="bi bi-arrow-up-right"></i> {{ $totalUsers ? number_format($activeUsers / $totalUsers * 100) : 0 }}%</span></div><div class="metric-label">Active Employees</div><div class="metric-value">{{ number_format($activeUsers) }}</div><div class="metric-note">Of {{ number_format($totalUsers) }} Total Employees</div></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon amber"><i class="bi bi-diagram-3"></i></span><span class="metric-chip">Workspace</span></div><div class="metric-label">Sales teams</div><div class="metric-value">{{ number_format($teamCount) }}</div><div class="metric-note">Teams across your organization</div></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon rose"><i class="bi bi-person-lines-fill"></i></span><span class="metric-chip positive"><i class="bi bi-arrow-up-right"></i> {{ number_format($monthlyData) }} this month</span></div><div class="metric-label">Lead records</div><div class="metric-value">{{ number_format($dataCount) }}</div><div class="metric-note">{{ number_format($monthlyData) }} added this month</div></article>
    </div>

    <div class="dashboard-panels">
        <section class="panel activity-panel">
            <div class="panel-heading"><div><h3>Lead activity</h3><p>Your latest customer records across the workspace</p></div><a href="{{ route('data.index') }}" class="text-link">View all <i class="bi bi-arrow-up-right"></i></a></div>
            @if($recentData->isNotEmpty())
                <div class="activity-table-wrap"><table class="activity-table"><thead><tr><th>Business</th><th>Owner</th><th>Industry</th><th>Status</th><th>Added</th></tr></thead><tbody>
                    @foreach($recentData as $record)
                        @php $statusColor = \App\Models\Data::DATA_TYPE_COLORS[$record->data_type] ?? '#94a3b8'; @endphp
                        <tr><td><div class="business-cell"><span class="business-avatar">{{ strtoupper(substr($record->business_name ?: 'B', 0, 1)) }}</span><span><strong>{{ $record->business_name ?: 'Unnamed business' }}</strong><small>{{ $record->contact_name ?: 'No contact added' }} · {{ $record->business_code }}</small></span></div></td><td>{{ $record->owner?->name ?? 'Unassigned' }}</td><td>{{ $record->industry?->name ?? '—' }}</td><td><span class="status-badge" style="--status-color: {{ $statusColor }}">{{ $record->data_type ?: 'New' }}</span></td><td>{{ $record->created_at?->diffForHumans() ?? '—' }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @else
                <div class="empty-state"><span><i class="bi bi-inbox"></i></span><strong>Your lead activity will show up here</strong><p>When records are added to the workspace, you’ll find them here.</p>@if(auth()->user()->hasPermission('data'))<a href="{{ route('data.index') }}" class="button-secondary">Explore data <i class="bi bi-arrow-right"></i></a>@endif</div>
            @endif
        </section>

        <aside class="panel breakdown-panel">
            <div class="panel-heading"><div><h3>Lead status</h3><p>Distribution by current status</p></div><span class="panel-menu"><i class="bi bi-three-dots"></i></span></div>
            @if($statuses->isNotEmpty())
                <div class="status-summary"><div><strong>{{ number_format($dataCount) }}</strong><span>total records</span></div><div class="donut-chart" style="--chart-value: {{ min(100, $statuses->first()->total / $statusTotal * 100) }}%"><span>{{ number_format($statuses->first()->total / $statusTotal * 100) }}<small>%</small></span></div></div>
                <div class="status-list">
                    @foreach($statuses as $status)
                        @php $statusColor = \App\Models\Data::DATA_TYPE_COLORS[$status->data_type] ?? '#94a3b8'; @endphp
                        <div class="status-row"><span class="status-name"><i style="--status-color: {{ $statusColor }}"></i>{{ $status->data_type }}</span><span class="status-total">{{ number_format($status->total) }}</span><span class="status-percent">{{ number_format($status->total / $statusTotal * 100) }}%</span></div>
                    @endforeach
                </div>
            @else
                <div class="empty-chart"><div class="chart-placeholder"><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div><p>Status insights appear once records are added.</p></div>
            @endif
            @if(auth()->user()->hasPermission('data'))<a href="{{ route('data.index') }}" class="panel-footer-link">Open lead workspace <i class="bi bi-arrow-right"></i></a>@endif
        </aside>
    </div>

    <section class="panel mt-4">
        <div class="panel-heading">
            <div><h3>Converted leads</h3><p>{{ number_format($convertedLeadsCount) }} records with a qualified lead type</p></div>
            <a href="{{ route('admin.leads.index') }}" class="text-link">Open lead page <i class="bi bi-arrow-up-right"></i></a>
        </div>
        @if($recentConvertedLeads->isNotEmpty())
            <div class="activity-table-wrap">
                <table class="activity-table">
                    <thead><tr><th>Business</th><th>Owner</th><th>Industry</th><th>Lead type</th><th>Updated</th></tr></thead>
                    <tbody>
                        @foreach($recentConvertedLeads as $record)
                            @php $statusColor = \App\Models\Data::DATA_TYPE_COLORS[$record->data_type] ?? '#198754'; @endphp
                            <tr>
                                <td><div class="business-cell"><span class="business-avatar">{{ strtoupper(substr($record->business_name ?: 'B', 0, 1)) }}</span><span><strong>{{ $record->business_name ?: 'Unnamed business' }}</strong><small>{{ $record->business_code }}</small></span></div></td>
                                <td>{{ $record->owner?->name ?? 'Unassigned' }}</td>
                                <td>{{ $record->industry?->name ?? '—' }}</td>
                                <td><span class="status-badge" style="--status-color: {{ $statusColor }}">{{ $record->data_type }}</span></td>
                                <td>{{ $record->updated_at?->diffForHumans() ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state"><span><i class="bi bi-check2-circle"></i></span><strong>No converted leads yet</strong><p>Records marked with a Qualified lead type will appear here.</p></div>
        @endif
    </section>

    <div class="dashboard-footnote"><span><i class="bi bi-shield-check"></i> Your workspace is up to date</span><span>Updated {{ now()->format('M j, Y · g:i A') }}</span></div>
</div>
@endsection
