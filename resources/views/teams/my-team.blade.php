@extends('layouts.crm')
@section('title', 'My Team')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 mb-1">My Team</h2>
        @if($isAdminView)
            <p class="text-secondary mb-0">Active employees who are not assigned to an active team.</p>
        @else
            <p class="text-secondary mb-0">Active members in the team{{ $teams->count() === 1 ? '' : 's' }} you lead.</p>
        @endif
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
</div>

@if($isAdminView)
    <section class="crm-card p-4" aria-labelledby="unassigned-employees-heading">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h3 class="h5 mb-1" id="unassigned-employees-heading">Unassigned Employees</h3>
                <p class="small text-secondary mb-0">These employees remain unassigned until added to a team.</p>
            </div>
            <span class="badge text-bg-primary">{{ $unassignedEmployees->count() }} {{ \Illuminate\Support\Str::plural('employee', $unassignedEmployees->count()) }}</span>
        </div>
        @if($unassignedEmployees->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Employee ID</th>
                            <th>Designation</th>
                            <th>Contact</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unassignedEmployees as $employee)
                            <tr>
                                <td>
                                    <strong>{{ $employee->name }}</strong>
                                    <div class="small text-secondary">{{ $employee->email }}</div>
                                </td>
                                <td>{{ $employee->employee_id ?: '-' }}</td>
                                <td>{{ $employee->designation ?: '-' }}</td>
                                <td>{{ $employee->mobile ?: '-' }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($employee->role)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-secondary">No active employees are currently unassigned.</div>
        @endif
    </section>
@else
    @foreach($teams as $team)
        <section class="crm-card p-4 mb-4" aria-labelledby="team-{{ $team->id }}-heading">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h3 class="h5 mb-1" id="team-{{ $team->id }}-heading">{{ $team->name }}</h3>
                    <div class="small text-secondary">{{ $team->code }}</div>
                </div>
                <span class="badge text-bg-primary">{{ $team->members->count() }} {{ \Illuminate\Support\Str::plural('member', $team->members->count()) }}</span>
            </div>
            @if($team->description)
                <p class="text-secondary">{{ $team->description }}</p>
            @endif
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Employee ID</th>
                            <th>Designation</th>
                            <th>Contact</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($team->members as $member)
                            <tr>
                                <td>
                                    <strong>{{ $member->user->name }}</strong>
                                    @if((int) $member->user_id === (int) $team->leader_id)
                                        <span class="badge text-bg-info ms-1">Team Leader</span>
                                    @endif
                                    <div class="small text-secondary">{{ $member->user->email }}</div>
                                </td>
                                <td>{{ $member->user->employee_id ?: '-' }}</td>
                                <td>{{ $member->user->designation ?: '-' }}</td>
                                <td>{{ $member->user->mobile ?: '-' }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($member->user->role)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
@endif
@endsection
