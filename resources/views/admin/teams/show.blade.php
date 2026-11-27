@extends('layouts.crm')
@section('title', $team->name)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h4 mb-1">{{ $team->name }}</h2><div class="text-secondary">{{ $team->code }} · {{ $team->leader?->name ?? 'No Team Leader' }}</div></div>
    <a href="{{ route('admin.teams.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Teams</a>
</div>
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="row g-4">
    <div class="col-lg-7">
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Team Members</h3>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Name</th><th>Role</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($team->members as $member)
                        <tr>
                            <td><strong>{{ $member->user->name }}</strong><div class="small text-secondary">{{ $member->user->email }}</div></td>
                            <td>{{ str_replace('_', ' ', ucfirst($member->user->role)) }}</td>
                            <td><span class="badge {{ $member->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $member->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#permissions-{{ $member->id }}">Permissions</button>
                            </td>
                        </tr>
                        <tr class="collapse" id="permissions-{{ $member->id }}">
                            <td colspan="4">
                                <form method="POST" action="{{ route('admin.teams.members.permissions.update', [$team, $member]) }}" class="permission-group">
                                    @csrf @method('PUT')
                                    <div class="row g-2">
                                        @foreach($permissions as $permission)
                                            <div class="col-md-4">
                                                <label class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" {{ $member->permissions->contains($permission->id) ? 'checked' : '' }}>
                                                    <span class="form-check-label">{{ $permission->name }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button class="btn btn-sm btn-primary mt-3">Save Permissions</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4 text-secondary">No members yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="crm-card p-4 mb-4">
            <h3 class="h5 mb-3">Available Employees</h3>
            @if($availableEmployees->isEmpty())
                <p class="text-secondary mb-0">No unassigned employees available.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Employee</th><th></th></tr></thead>
                        <tbody>
                            @foreach($availableEmployees as $employee)
                                <tr>
                                    <td>
                                        <strong>{{ $employee->name }}</strong>
                                        <div class="small text-secondary">{{ $employee->email }}</div>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.teams.members.assign', $team) }}">
                                            @csrf
                                            <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                                            <button class="btn btn-sm btn-outline-primary">Add</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Add Team Member</h3>
            <form method="POST" action="{{ route('admin.teams.members.store', $team) }}">
                @csrf
                <div class="mb-3"><label class="form-label">Full Name</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="{{ old('email') }}" required></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="8" required></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Mobile</label><input class="form-control" name="mobile" value="{{ old('mobile') }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Employee ID</label><input class="form-control" name="employee_id" value="{{ old('employee_id') }}"></div>
                </div>
                <div class="mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option value="employee">Sales Employee</option><option value="team_leader">Team Leader</option></select></div>
                <label class="form-label">Permitted Tabs</label>
                <div class="permission-group">
                    @foreach($permissions as $permission)
                        <label class="form-check d-block mb-2">
                            <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $permission->id }}">
                            <span class="form-check-label">{{ $permission->name }}</span>
                        </label>
                    @endforeach
                </div>
                <button class="btn btn-primary w-100 mt-3">Create Member</button>
            </form>
        </div>
    </div>
</div>
@endsection
