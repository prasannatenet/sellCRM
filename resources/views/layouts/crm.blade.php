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
        body { background:var(--background); }
        .crm-sidebar { width:248px; min-height:100vh; background:var(--sidebar); position:fixed; inset:0 auto 0 0; z-index:1000; }
        .crm-brand { height:72px; display:flex; align-items:center; gap:10px; padding:0 22px; color:#fff; font-weight:700; font-size:20px; }
        .crm-nav { padding:12px; }
        .crm-nav a { color:#cbd5e1; display:flex; align-items:center; gap:10px; text-decoration:none; padding:10px 12px; border-radius:8px; margin-bottom:3px; }
        .crm-nav a:hover,.crm-nav a.active { color:#fff; background:#312e81; }
        .crm-main { margin-left:248px; min-height:100vh; }
        .crm-topbar { height:72px; background:#fff; border-bottom:1px solid #e8edf4; display:flex; align-items:center; justify-content:space-between; padding:0 28px; }
        .crm-content { padding:28px; }
        .crm-card { background:#fff; border:1px solid #e8edf4; border-radius:14px; box-shadow:0 4px 18px rgba(15,23,42,.035); }
        .stat-card { background:#fff; border:1px solid #e8edf4; border-radius:14px; padding:20px; }
        .stat-value { font-size:28px; font-weight:750; }
        .permission-group { border:1px solid #e5e7eb; border-radius:10px; padding:14px; }
        @media (max-width: 991px) { .crm-sidebar { transform:translateX(-100%); } .crm-main { margin-left:0; } }
    </style>
</head>
<body>
<aside class="crm-sidebar">
    <div class="crm-brand"><i class="bi bi-graph-up-arrow text-primary"></i> Sells CRM</div>
    <nav class="crm-nav">
        @if(auth()->user()->hasPermission('dashboard'))
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid"></i> Dashboard</a>
        @endif
        @if(auth()->user()->hasPermission('leads'))
            <a href="{{ route('leads.index') }}" class="{{ request()->routeIs('leads.index') ? 'active' : '' }}"><i class="bi bi-people"></i> Leads</a>
        @endif
        @if(auth()->user()->hasPermission('followups'))
            <a href="#"><i class="bi bi-calendar-check"></i> Follow-ups</a>
        @endif
        @if(auth()->user()->hasPermission('calls'))
            <a href="#"><i class="bi bi-telephone"></i> Calls</a>
        @endif
        @if(auth()->user()->hasPermission('teams'))
            <a href="{{ route('admin.teams.index') }}" class="{{ request()->routeIs('admin.teams.*') ? 'active' : '' }}"><i class="bi bi-diagram-3"></i> Teams</a>
        @endif
        @if(auth()->user()->hasPermission('employees'))
            <a href="{{ route('admin.employees.index') }}" class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}"><i class="bi bi-person-badge"></i> Employees</a>
            <a href="{{ route('admin.designations.index') }}" class="{{ request()->routeIs('admin.designations.*') ? 'active' : '' }}"><i class="bi bi-diagram-2"></i> Designation Hierarchy</a>
            <a href="{{ route('admin.locations.index') }}" class="{{ request()->routeIs('admin.locations.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Lead Locations</a>
            <a href="{{ route('admin.industries.index') }}" class="{{ request()->routeIs('admin.industries.*') ? 'active' : '' }}"><i class="bi bi-buildings"></i> Industry Types</a>
        @endif
        @if(auth()->user()->hasPermission('imports'))
            <a href="{{ route('leads.imports.index') }}" class="{{ request()->routeIs('leads.imports.*') ? 'active' : '' }}"><i class="bi bi-upload"></i> Lead Imports</a>
        @endif
        @if(auth()->user()->hasPermission('distribution'))
            <a href="#"><i class="bi bi-share"></i> Lead Distribution</a>
        @endif
        @if(auth()->user()->hasPermission('reports'))
            <a href="#"><i class="bi bi-bar-chart"></i> Reports</a>
        @endif
        @if(auth()->user()->hasPermission('live_activity'))
            <a href="#"><i class="bi bi-broadcast"></i> Live Activity</a>
        @endif
        @if(auth()->user()->hasPermission('notifications'))
            <a href="#"><i class="bi bi-bell"></i> Notifications</a>
        @endif
        @if(auth()->user()->hasPermission('settings'))
            <a href="#"><i class="bi bi-gear"></i> Settings</a>
        @endif
        @if(auth()->user()->hasPermission('audit_logs'))
            <a href="#"><i class="bi bi-journal-text"></i> Audit Logs</a>
        @endif
    </nav>
</aside>
<main class="crm-main">
    <header class="crm-topbar">
        <h1 class="h5 mb-0 fw-bold">@yield('title', 'Dashboard')</h1>
        <div class="d-flex align-items-center gap-3">
            <span class="badge text-bg-light border">{{ str_replace('_', ' ', ucfirst(auth()->user()->role)) }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right"></i> Logout</button>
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
</body>
</html>
