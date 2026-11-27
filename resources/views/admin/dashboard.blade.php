@extends('layouts.crm')
@section('title', 'Super Admin Dashboard')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="stat-card"><div class="text-secondary">Users</div><div class="stat-value">{{ \App\Models\User::count() }}</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-secondary">Active Users</div><div class="stat-value">{{ \App\Models\User::where('is_active', true)->count() }}</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-secondary">Teams</div><div class="stat-value">{{ \App\Models\Team::count() }}</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-secondary">Team Members</div><div class="stat-value">{{ \App\Models\TeamMember::count() }}</div></div></div>
</div>
<div class="crm-card p-4">
    <h2 class="h5">Welcome, {{ auth()->user()->name }}</h2>
    <p class="text-secondary mb-3">Manage teams, users, and tab-level permissions for the CRM.</p>
    <a class="btn btn-primary" href="{{ route('admin.teams.index') }}"><i class="bi bi-diagram-3 me-1"></i> Manage Teams</a>
</div>
@endsection
