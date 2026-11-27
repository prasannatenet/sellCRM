<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sells CRM')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --sidebar:#111827; --primary:#4f46e5; --background:#f4f7fb; }
        body { background:var(--background); color:#172033; }
        .crm-sidebar { width:260px; height:100vh; background:linear-gradient(180deg,#111827 0%,#151d30 100%); position:fixed; inset:0 auto 0 0; z-index:1000; display:flex; flex-direction:column; box-shadow:8px 0 28px rgba(15,23,42,.08); }
        .crm-brand { min-height:82px; display:flex; align-items:center; gap:12px; padding:0 20px; color:#fff; border-bottom:1px solid rgba(255,255,255,.08); }
        .crm-brand-icon { width:40px; height:40px; display:grid; place-items:center; border-radius:12px; background:linear-gradient(135deg,#6366f1,#4338ca); color:#fff; font-size:19px; box-shadow:0 6px 16px rgba(79,70,229,.32); }
        .crm-brand-name { font-size:16px; font-weight:750; letter-spacing:.01em; line-height:1.2; }
        .crm-brand-caption { color:#94a3b8; font-size:10px; font-weight:700; letter-spacing:.14em; margin-top:4px; }
        .crm-sidebar-close { display:none; margin-left:auto; color:#94a3b8; border:0; background:transparent; font-size:20px; }
        .crm-nav { flex:1; overflow-y:auto; padding:16px 12px 24px; scrollbar-color:#475569 transparent; scrollbar-width:thin; }
        .crm-nav-group + .crm-nav-group { margin-top:20px; }
        .crm-nav-heading { padding:0 12px; margin-bottom:8px; color:#78869b; font-size:10px; font-weight:750; letter-spacing:.13em; text-transform:uppercase; }
        .crm-nav a { color:#cbd5e1; display:flex; align-items:center; gap:12px; text-decoration:none; padding:10px 12px; border:1px solid transparent; border-radius:9px; margin-bottom:4px; font-size:13px; font-weight:550; transition:background .18s ease,color .18s ease,border-color .18s ease; }
        .crm-nav a i { width:18px; color:#94a3b8; font-size:16px; text-align:center; }
        .crm-nav a:hover { color:#fff; background:rgba(255,255,255,.07); }
        .crm-nav a.active { color:#fff; background:linear-gradient(100deg,rgba(79,70,229,.38),rgba(79,70,229,.16)); border-color:rgba(129,140,248,.2); box-shadow:inset 3px 0 #818cf8; }
        .crm-nav a.active i { color:#a5b4fc; }
        .crm-main { margin-left:260px; min-height:100vh; }
        .crm-topbar { min-height:82px; background:rgba(255,255,255,.94); border-bottom:1px solid #e8edf4; display:flex; align-items:center; justify-content:space-between; gap:20px; padding:12px 32px; box-shadow:0 3px 14px rgba(15,23,42,.025); }
        .crm-header-title { font-size:19px; font-weight:750; letter-spacing:-.02em; }
        .crm-header-kicker { color:#7c8799; font-size:10px; font-weight:750; letter-spacing:.14em; text-transform:uppercase; margin-bottom:3px; }
        .crm-header-account { display:flex; align-items:center; gap:12px; }
        .crm-account-avatar { width:38px; height:38px; display:grid; place-items:center; border-radius:12px; background:#eef2ff; color:#4338ca; font-size:15px; font-weight:750; }
        .crm-account-name { color:#263247; font-size:13px; font-weight:700; line-height:1.25; }
        .crm-account-role { color:#7c8799; font-size:11px; text-transform:capitalize; margin-top:3px; }
        .crm-logout { border-radius:9px; padding:7px 11px; font-weight:600; }
        .crm-sidebar-toggle { display:none; width:38px; height:38px; border:1px solid #e5eaf2; border-radius:10px; background:#fff; color:#344054; font-size:18px; }
        .crm-sidebar-backdrop { display:none; }
        .crm-content { padding:30px 32px; }
        .crm-card { background:#fff; border:1px solid #e8edf4; border-radius:14px; box-shadow:0 4px 18px rgba(15,23,42,.035); }
        .stat-card { background:#fff; border:1px solid #e8edf4; border-radius:14px; padding:20px; }
        .stat-value { font-size:28px; font-weight:750; }
        .permission-group { border:1px solid #e5e7eb; border-radius:10px; padding:14px; }
        @media (max-width: 991px) {
            .crm-sidebar { width:min(280px,86vw); transform:translateX(-105%); transition:transform .22s ease; }
            .crm-sidebar.is-open { transform:translateX(0); }
            .crm-sidebar-close,.crm-sidebar-toggle { display:inline-grid; place-items:center; }
            .crm-sidebar-backdrop.is-visible { display:block; position:fixed; inset:0; z-index:999; background:rgba(15,23,42,.48); backdrop-filter:blur(2px); }
            .crm-main { margin-left:0; }
            .crm-topbar { padding:12px 20px; }
            .crm-content { padding:24px 20px; }
        }
        @media (max-width: 575px) {
            .crm-topbar { gap:12px; padding:12px 16px; }
            .crm-header-title { font-size:17px; }
            .crm-header-account { gap:8px; }
            .crm-account-avatar { width:34px; height:34px; }
            .crm-account-role { display:none; }
            .crm-logout { padding:7px 9px; font-size:0; }
            .crm-logout i { font-size:15px; }
            .crm-content { padding:20px 16px; }
        }
    </style>
</head>
<body>
@php
    $crmUser = auth()->user();
    $canViewDashboard = $crmUser->hasPermission('dashboard');
    $canViewLeads = $crmUser->hasPermission('leads');
    $canViewFollowUps = $crmUser->hasPermission('followups');
    $canViewCalls = $crmUser->hasPermission('calls');
    $canViewDistribution = $crmUser->hasPermission('distribution');
    $canViewImports = $crmUser->hasPermission('imports');
    $canViewTeams = $crmUser->hasPermission('teams');
    $canViewEmployees = $crmUser->hasPermission('employees');
    $canViewReports = $crmUser->hasPermission('reports');
    $canViewLiveActivity = $crmUser->hasPermission('live_activity');
    $canViewNotifications = $crmUser->hasPermission('notifications');
    $canViewSettings = $crmUser->hasPermission('settings');
    $canViewAuditLogs = $crmUser->hasPermission('audit_logs');
@endphp
<aside class="crm-sidebar" id="crm-sidebar" aria-label="Main navigation">
    <div class="crm-brand">
        <div class="crm-brand-icon"><i class="bi bi-graph-up-arrow"></i></div>
        <div>
            <div class="crm-brand-name">Sells CRM</div>
            <div class="crm-brand-caption">SALES WORKSPACE</div>
        </div>
        <button type="button" class="crm-sidebar-close" aria-label="Close navigation" aria-controls="crm-sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <nav class="crm-nav">
        @if($canViewDashboard)
            <div class="crm-nav-group">
                <div class="crm-nav-heading">Workspace</div>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid"></i> Dashboard</a>
            </div>
        @endif
        @if($canViewLeads || $canViewFollowUps || $canViewCalls || $canViewDistribution || $canViewImports)
            <div class="crm-nav-group">
                <div class="crm-nav-heading">Sales</div>
                @if($canViewLeads)
                    <a href="{{ route('leads.index') }}" class="{{ request()->routeIs('leads.index') ? 'active' : '' }}"><i class="bi bi-people"></i> Leads</a>
                @endif
                @if($canViewFollowUps)
                    <a href="#"><i class="bi bi-calendar-check"></i> Follow-ups</a>
                @endif
                @if($canViewCalls)
                    <a href="#"><i class="bi bi-telephone"></i> Calls</a>
                @endif
                @if($canViewDistribution)
                    <a href="#"><i class="bi bi-share"></i> Lead Distribution</a>
                @endif
                @if($canViewImports)
                    <a href="{{ route('leads.imports.index') }}" class="{{ request()->routeIs('leads.imports.*') ? 'active' : '' }}"><i class="bi bi-upload"></i> Lead Imports</a>
                @endif
            </div>
        @endif
        @if($canViewTeams || $canViewEmployees)
            <div class="crm-nav-group">
                <div class="crm-nav-heading">Organization</div>
                @if($canViewTeams)
                    <a href="{{ route('admin.teams.index') }}" class="{{ request()->routeIs('admin.teams.*') ? 'active' : '' }}"><i class="bi bi-diagram-3"></i> Teams</a>
                @endif
                @if($canViewEmployees)
                    <a href="{{ route('admin.employees.index') }}" class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}"><i class="bi bi-person-badge"></i> Employees</a>
                    <a href="{{ route('admin.designations.index') }}" class="{{ request()->routeIs('admin.designations.*') ? 'active' : '' }}"><i class="bi bi-diagram-2"></i> Designation Hierarchy</a>
                    <a href="{{ route('admin.locations.index') }}" class="{{ request()->routeIs('admin.locations.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Lead Locations</a>
                    <a href="{{ route('admin.industries.index') }}" class="{{ request()->routeIs('admin.industries.*') ? 'active' : '' }}"><i class="bi bi-buildings"></i> Industry Types</a>
                @endif
            </div>
        @endif
        @if($canViewReports || $canViewLiveActivity)
            <div class="crm-nav-group">
                <div class="crm-nav-heading">Insights</div>
                @if($canViewReports)
                    <a href="#"><i class="bi bi-bar-chart"></i> Reports</a>
                @endif
                @if($canViewLiveActivity)
                    <a href="#"><i class="bi bi-broadcast"></i> Live Activity</a>
                @endif
            </div>
        @endif
        @if($canViewNotifications || $canViewSettings || $canViewAuditLogs)
            <div class="crm-nav-group">
                <div class="crm-nav-heading">Administration</div>
                @if($canViewNotifications)
                    <a href="#"><i class="bi bi-bell"></i> Notifications</a>
                @endif
                @if($canViewSettings)
                    <a href="#"><i class="bi bi-gear"></i> Settings</a>
                @endif
                @if($canViewAuditLogs)
                    <a href="#"><i class="bi bi-journal-text"></i> Audit Logs</a>
                @endif
            </div>
        @endif
    </nav>
</aside>
<div class="crm-sidebar-backdrop" aria-hidden="true"></div>
<main class="crm-main">
    <header class="crm-topbar">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="crm-sidebar-toggle" aria-label="Open navigation" aria-controls="crm-sidebar" aria-expanded="false">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <div class="crm-header-kicker">Sells CRM / Workspace</div>
                <h1 class="crm-header-title mb-0">@yield('title', 'Dashboard')</h1>
            </div>
        </div>
        <div class="crm-header-account">
            <div class="crm-account-avatar" aria-hidden="true">{{ strtoupper(substr($crmUser->name, 0, 1)) }}</div>
            <div class="d-none d-sm-block">
                <div class="crm-account-name">{{ $crmUser->name }}</div>
                <div class="crm-account-role">{{ str_replace('_', ' ', $crmUser->role) }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="ms-1">
                @csrf
                <button class="btn btn-sm btn-outline-secondary crm-logout" aria-label="Log out"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline"> Logout</span></button>
            </form>
        </div>
    </header>
    <div class="crm-content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @yield('content')
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const crmSidebar = document.getElementById('crm-sidebar');
    const crmSidebarToggle = document.querySelector('.crm-sidebar-toggle');
    const crmSidebarClose = document.querySelector('.crm-sidebar-close');
    const crmSidebarBackdrop = document.querySelector('.crm-sidebar-backdrop');

    function setCrmSidebarOpen(isOpen) {
        crmSidebar.classList.toggle('is-open', isOpen);
        crmSidebarBackdrop.classList.toggle('is-visible', isOpen);
        crmSidebarToggle.setAttribute('aria-expanded', String(isOpen));
    }

    crmSidebarToggle.addEventListener('click', function () {
        setCrmSidebarOpen(!crmSidebar.classList.contains('is-open'));
    });
    crmSidebarClose.addEventListener('click', function () {
        setCrmSidebarOpen(false);
    });
    crmSidebarBackdrop.addEventListener('click', function () {
        setCrmSidebarOpen(false);
    });
    crmSidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            setCrmSidebarOpen(false);
        });
    });
</script>
</body>
</html>
