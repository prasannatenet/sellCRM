@extends('layouts.crm')
@section('title', 'Team Leader Dashboard')
@section('content')
@php
$teams = auth()->user()->ledTeams()->withCount('members')->get();
@endphp
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card"><div class="text-secondary">My Teams</div><div class="stat-value">{{ $teams->count() }}</div></div></div>
    <div class="col-md-4"><div class="stat-card"><div class="text-secondary">Team Members</div><div class="stat-value">{{ $teams->sum('members_count') }}</div></div></div>
</div>
<div class="crm-card p-4"><h2 class="h5">Team workspace</h2><p class="text-secondary mb-0">Only the tabs granted by the Super Admin are available to you.</p></div>
@endsection
