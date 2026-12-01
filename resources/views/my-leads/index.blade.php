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
    .my-leads-share { display:inline-flex; align-items:center; gap:8px; padding:10px 14px; border:0; border-radius:10px; background:#cf2e56; color:#fff; font-size:13px; font-weight:700; box-shadow:0 5px 12px rgba(207,46,86,.16); }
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
            <p>{{ $isTeamLeaderView ? 'Leads your team members chose to share with you.' : 'Leads you changed to Qualified, Warm, or Cold status.' }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($canShareLeads)
                @if($unsharedTotal > 0)<form method="POST" action="{{ route('my-leads.share') }}">@csrf<button class="my-leads-share" type="submit"><i class="bi bi-share"></i> Share your leads <span class="badge text-bg-light text-dark">{{ $unsharedTotal }}</span></button></form>
                @else<span class="my-leads-total"><i class="bi bi-check2-circle"></i>All leads shared</span>@endif
            @endif
            <div class="my-leads-total"><i class="bi bi-people"></i>{{ number_format($totalLeads) }} {{ \Illuminate\Support\Str::plural('lead', $totalLeads) }}</div>
        </div>
    </header>
    @if(session('success'))<div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div>@endif

    <section class="my-leads-stats" aria-label="Lead totals by status">
        @foreach([
            'Qualified Leads' => ['Qualified leads', 'qualified', 'bi-check2-circle'],
            'Warm Leads' => ['Warm leads', 'warm', 'bi-sun'],
            'Cold Leads' => ['Cold leads', 'cold', 'bi-snow'],
        ] as $type => [$label, $class, $icon])
            <article class="my-leads-stat">
                <span class="my-leads-stat-icon {{ $class }}"><i class="bi {{ $icon }}"></i></span>
                <div><div class="my-leads-stat-label">{{ $label }}</div><div class="my-leads-stat-value">{{ number_format($statusTotals[$type] ?? 0) }}</div></div>
            </article>
        @endforeach
    </section>

    <section class="my-leads-panel">
        <div class="my-leads-panel-head">
            <div><h2>{{ $isTeamLeaderView ? 'Shared team leads' : 'Your changed leads' }}</h2><p>Open a lead to review its contact and project details.</p></div>
            <span class="small text-secondary">{{ number_format($leads->total()) }} total</span>
        </div>
        <div class="my-leads-table-wrap">
            <table class="table my-leads-table align-middle">
                <thead><tr><th>Business</th><th>Industry</th><th>City</th><th>Lead type</th><th>Owner</th><th>Last updated</th><th></th></tr></thead>
                <tbody>
                    @forelse($leads as $lead)
                        @php($statusClass = $lead->data_type === 'Qualified Leads' ? 'qualified' : ($lead->data_type === 'Warm Leads' ? 'warm' : 'cold'))
                        <tr>
                            <td><span class="my-leads-business">{{ $lead->business_name ?: 'Unnamed business' }}</span></td>
                            <td>{{ $lead->industry?->name ?? '—' }}</td>
                            <td>{{ $lead->city?->name ?? '—' }}</td>
                            <td><span class="my-leads-status {{ $statusClass }}">{{ $lead->data_type }}</span></td>
                            <td>{{ $lead->owner?->name ?? 'Unassigned' }}</td>
                            <td>{{ $lead->updated_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td class="d-flex align-items-center gap-2"><a class="my-leads-view" href="{{ route('data.show', $lead) }}">View lead <i class="bi bi-arrow-up-right"></i></a>@if(in_array($lead->id, $sharedIds, true))<span class="badge text-bg-success">Shared</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="my-leads-empty"><span class="my-leads-empty-icon"><i class="bi bi-inbox"></i></span><strong>{{ $isTeamLeaderView ? 'No team leads have been shared yet' : 'No changed leads yet' }}</strong><p>{{ $isTeamLeaderView ? 'Your employees can use Share your leads to add leads to this team view.' : 'Change an assigned lead to Qualified, Warm, or Cold to add it here.' }}</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leads->hasPages())<div class="my-leads-pagination">{{ $leads->onEachSide(1)->links('pagination::bootstrap-5') }}</div>@endif
    </section>
</div>
@endsection
