@extends('layouts.crm')

@section('title', 'My Leads')

@section('content')
<style>
    .my-leads-page { max-width: 1540px; margin: 0 auto; }
    .my-leads-heading { display:flex; justify-content:space-between; align-items:flex-end; gap:20px; margin-bottom:24px; }
    .my-leads-eyebrow { color:#c72b51; font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; margin-bottom:7px; }
    .my-leads-heading h1 { margin:0; color:#282830; font-size:27px; font-weight:760; letter-spacing:-.04em; }
    .my-leads-heading p { margin:6px 0 0; color:#858590; font-size:14px; }
    .my-leads-total { display:inline-flex; align-items:center; gap:8px; white-space:nowrap; padding:10px 14px; border:1px solid #eee8eb; border-radius:11px; color:#45414a; background:#fff; font-size:13px; font-weight:700; }
    .my-leads-total i { color:#c72b51; font-size:16px; }
    .my-leads-share { display:inline-flex; align-items:center; gap:6px; padding:7px 10px; border:0; border-radius:8px; background:#cf2e56; color:#fff; font-size:12px; font-weight:700; }
    .my-leads-share:hover { background:#b92048; }
    .my-leads-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-bottom:20px; }
    .my-leads-stat { display:flex; align-items:center; gap:14px; min-width:0; padding:17px 19px; border:1px solid #eee9ec; border-radius:14px; background:#fff; box-shadow:0 5px 18px rgba(35,25,35,.035); }
    .my-leads-stat-icon { width:42px; height:42px; flex:0 0 42px; display:grid; place-items:center; border-radius:12px; font-size:18px; }
    .my-leads-stat-icon.qualified { color:#168252; background:#e8f6ee; }
    .my-leads-stat-icon.warm { color:#bd7412; background:#fff4dc; }
    .my-leads-stat-icon.cold { color:#2870c7; background:#eaf2ff; }
    .my-leads-stat-label { color:#777681; font-size:12px; font-weight:650; }
    .my-leads-stat-value { margin-top:2px; color:#272630; font-size:25px; font-weight:760; line-height:1.15; }
    .my-leads-panel { overflow:hidden; border:1px solid #eee9ec; border-radius:14px; background:#fff; box-shadow:0 5px 20px rgba(35,25,35,.035); }
    .my-leads-panel-head { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:17px 20px; border-bottom:1px solid #f0edef; }
    .my-leads-panel-head h2 { margin:0; color:#302e36; font-size:15px; font-weight:730; }
    .my-leads-panel-head p { margin:4px 0 0; color:#8a8993; font-size:12px; }
    .my-leads-table-wrap { overflow:auto; }
    .my-leads-table { min-width:920px; margin:0; }
    .my-leads-table thead th { padding:12px 16px; border-bottom:1px solid #ece9ec; background:#faf9fa; color:#777681; font-size:10px; font-weight:750; letter-spacing:.08em; text-transform:uppercase; white-space:nowrap; }
    .my-leads-table tbody td { padding:14px 16px; border-color:#f1eff1; color:#4b4952; font-size:13px; white-space:nowrap; }
    .my-leads-table tbody tr:hover { background:#fdfbfc; }
    .my-leads-business { color:#272630; font-weight:700; }
    .my-leads-status { display:inline-flex; align-items:center; padding:5px 9px; border:1px solid transparent; border-radius:999px; font-size:11px; font-weight:700; }
    .my-leads-status.qualified { color:#13764b; border-color:#ccebd9; background:#eef9f2; }
    .my-leads-status.warm { color:#9a620d; border-color:#f3e0b5; background:#fff8e9; }
    .my-leads-status.cold { color:#2868b4; border-color:#d5e5fb; background:#f0f6ff; }
    .my-leads-view { display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border:1px solid #f0d5de; border-radius:8px; background:#fff8fa; color:#bd2b51; font-size:12px; font-weight:700; text-decoration:none; }
    .my-leads-view:hover { color:#a91d42; border-color:#e5b8c6; background:#fff2f6; }
    .my-leads-empty { padding:54px 20px; text-align:center; color:#898893; }
    .my-leads-empty-icon { width:48px; height:48px; display:grid; place-items:center; margin:0 auto 12px; border-radius:15px; background:#f8f3f5; color:#c72b51; font-size:20px; }
    .my-leads-empty strong { display:block; color:#44414a; font-size:14px; }
    .my-leads-empty p { margin:5px 0 0; font-size:12px; }
    .my-leads-pagination { display:flex; justify-content:center; padding:14px 18px; border-top:1px solid #f0edef; }
    .my-leads-pagination nav { display:flex; justify-content:center; }
    .my-leads-pagination .pagination { margin-bottom:0; }
    .my-leads-pagination svg { width:16px; height:16px; }
    @media (max-width:767px) {
        .my-leads-heading { align-items:flex-start; flex-direction:column; gap:13px; margin-bottom:18px; }
        .my-leads-heading h1 { font-size:23px; }
        .my-leads-stats { grid-template-columns:1fr; gap:9px; margin-bottom:15px; }
        .my-leads-stat { padding:13px 15px; }
        .my-leads-stat-value { font-size:22px; }
        .my-leads-panel-head { padding:14px 15px; }
    }
</style>

<div class="my-leads-page">
    <header class="my-leads-heading">
        <div>
            <div class="my-leads-eyebrow">{{ $isTeamLeaderView ? 'Your team pipeline' : 'Your sales pipeline' }}</div>
            <h1>My Leads</h1>
            <p>{{ $isTeamLeaderView ? 'Leads your team members chose to share with you.' : 'Converted leads appear here. Decide individually when each lead is ready for your team leader.' }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($canShareLeads && ! $isTeamLeaderView)
                <span class="my-leads-total"><i class="bi bi-info-circle"></i>Send leads for approval one at a time</span>
            @endif
            <div class="my-leads-total"><i class="bi bi-people"></i>{{ number_format($totalLeads) }} {{ \Illuminate\Support\Str::plural('lead', $totalLeads) }}</div>
        </div>
    </header>
    @if(session('success'))<div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm">{{ $errors->first() }}</div>@endif
    {{-- @if(! $canManageLeadSharing)<div class="alert alert-info border-0 shadow-sm">Your designation does not have the <strong>Lead Sharing</strong> permission. Ask an Admin to enable it in the Designation Hierarchy.</div>@endif --}}

    @if($isTeamLeaderView && $canManageLeadSharing)
        <section class="my-leads-panel mb-4">
            <div class="my-leads-panel-head"><div><h2>Pending lead approvals</h2><p>Approve a request to add the lead to your shared team pipeline.</p></div><span class="small text-secondary">{{ number_format($pendingRequests->total()) }} pending</span></div>
            <div class="my-leads-table-wrap">
                <table class="table my-leads-table align-middle">
                    <thead><tr><th>Business</th><th>Unique Code</th><th>Requested by</th><th>Lead type</th><th>Requested</th><th></th></tr></thead>
                    <tbody>
                        @forelse($pendingRequests as $pending)
                            @if($pending->data)
                                <tr>
                                    <td><a class="my-leads-business" href="{{ route('data.show', $pending->data) }}">{{ $pending->data->business_name ?: 'Unnamed business' }}</a></td>
                                    <td><code>{{ $pending->data->business_code }}</code></td>
                                    <td>{{ $pending->user?->name ?? 'Team member' }}</td>
                                    <td>{{ $pending->data->data_type }}</td>
                                    <td>{{ $pending->occurred_at?->format('M j, Y g:i A') }}</td>
                                    <td><form method="POST" action="{{ route('my-leads.share-requests.approve', $pending) }}">@csrf<button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check2 me-1"></i>Approve &amp; share</button></form></td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6"><div class="my-leads-empty"><strong>No lead approvals pending</strong><p>New employee requests will appear here.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pendingRequests->hasPages())<div class="my-leads-pagination">{{ $pendingRequests->onEachSide(1)->links('pagination::bootstrap-5') }}</div>@endif
        </section>
    @endif

    <section class="my-leads-stats" aria-label="Lead totals by status">
        @foreach($statusTotals as $type => $total)
            @php
                $typeColor = \App\Models\Data::DATA_TYPE_COLORS[$type] ?? '#64748b';
                $typeIcon = str_starts_with(strtolower($type), 'qualified') ? 'bi-check2-circle' : (str_contains(strtolower($type), 'warm') ? 'bi-sun' : (str_contains(strtolower($type), 'cold') ? 'bi-snow' : 'bi-stars'));
            @endphp
            <article class="my-leads-stat">
                <span class="my-leads-stat-icon" style="color:{{ $typeColor }};background-color:color-mix(in srgb, {{ $typeColor }} 12%, white)"><i class="bi {{ $typeIcon }}"></i></span>
                <div><div class="my-leads-stat-label">{{ $type }}</div><div class="my-leads-stat-value">{{ number_format($total) }}</div></div>
            </article>
        @endforeach
    </section>

    <section class="my-leads-panel">
        <div class="my-leads-panel-head">
            <div><h2>{{ $isTeamLeaderView ? 'Shared team leads' : 'Your changed leads' }}</h2><p>{{ $isTeamLeaderView ? 'Leads approved by you for your team pipeline.' : 'Unsent leads stay in your list while you continue working on them.' }}</p></div>
            <span class="small text-secondary">{{ number_format($leads->total()) }} total</span>
        </div>
        <div class="my-leads-table-wrap">
            <table class="table my-leads-table align-middle">
                <thead><tr><th>Business</th><th>Industry</th><th>City</th><th>Lead type</th><th>Owner</th><th>Last updated</th><th></th></tr></thead>
                <tbody>
                    @forelse($leads as $lead)
                        @php($statusClass = $lead->data_type === 'Qualified Leads' ? 'qualified' : ($lead->data_type === 'Warm Leads' ? 'warm' : 'cold'))
                        <tr>
                            <td><span class="my-leads-business">{{ $lead->business_name ?: 'Unnamed business' }}</span><div class="small text-secondary">{{ $lead->business_code }}</div></td>
                            <td>{{ $lead->industry?->name ?? '—' }}</td>
                            <td>{{ $lead->city?->name ?? '—' }}</td>
                            <td>
                                @if(! $isTeamLeaderView)
                                    <form method="POST" action="{{ route('data.data-type.update', $lead) }}" class="d-flex align-items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select class="form-select form-select-sm" name="data_type" aria-label="Lead type for {{ $lead->business_name ?: 'this lead' }}" required>
                                            @foreach(\App\Models\Data::DATA_TYPE_COLORS as $type => $color)
                                                <option value="{{ $type }}" @selected($lead->data_type === $type)>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                    </form>
                                @else
                                    <span class="my-leads-status {{ $statusClass }}" style="color:{{ \App\Models\Data::DATA_TYPE_COLORS[$lead->data_type] ?? '#64748b' }}">{{ $lead->data_type }}</span>
                                @endif
                            </td>
                            <td>{{ $lead->owner?->name ?? 'Unassigned' }}</td>
                            <td>{{ $lead->updated_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <a class="my-leads-view" href="{{ route('data.show', $lead) }}">View lead <i class="bi bi-arrow-up-right"></i></a>
                                    @if($isTeamLeaderView)
                                        <span class="badge text-bg-success">Shared</span>
                                    @elseif(($shareStatuses[$lead->id] ?? null) === 'lead_shared')
                                        <span class="badge text-bg-success">Approved</span>
                                    @elseif(($shareStatuses[$lead->id] ?? null) === 'lead_share_requested')
                                        <span class="badge text-bg-warning">Awaiting approval</span>
                                    @elseif($canShareLeads)
                                        <form method="POST" action="{{ route('my-leads.share') }}" class="d-flex align-items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="data_id" value="{{ $lead->id }}">
                                            <select class="form-select form-select-sm" name="recipient_user_id" required aria-label="Team leader for {{ $lead->business_name ?: 'this lead' }}">
                                                <option value="">Choose team leader</option>
                                                @foreach($shareRecipients as $recipient)
                                                    <option value="{{ $recipient->id }}">{{ $recipient->name }}</option>
                                                @endforeach
                                            </select>
                                            <button class="my-leads-share" type="submit"><i class="bi bi-send"></i> Send for approval</button>
                                        </form>
                                    @else
                                        <span class="small text-secondary">Continue working</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="my-leads-empty"><span class="my-leads-empty-icon"><i class="bi bi-inbox"></i></span><strong>{{ $isTeamLeaderView ? 'No team leads have been shared yet' : 'No changed leads yet' }}</strong><p>{{ $isTeamLeaderView ? 'Your employees can request approval to share their leads with you.' : 'Change an assigned lead from No Leads or Unreliable Data to another type to add it here.' }}</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leads->hasPages())<div class="my-leads-pagination">{{ $leads->onEachSide(1)->links('pagination::bootstrap-5') }}</div>@endif
    </section>
</div>
@endsection
