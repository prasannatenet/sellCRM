@extends('layouts.crm')
@section('title', 'Employees')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h4 mb-1">Employee Management</h2><p class="text-secondary mb-0">{{ number_format($employees->count()) }} employees · Create and manage sales employees.</p></div>
    <a href="{{ route('admin.employees.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Add Employee</a>
</div>
<div class="crm-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Employee</th><th>Employee ID</th><th>Designation</th><th>Team</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($employees as $employee)
                <tr>
                    <td><strong>{{ $employee->name }}</strong><div class="small text-secondary">{{ $employee->email }}</div></td>
                    <td>{{ $employee->employee_id }}</td>
                    <td>{{ $employee->designation ?: 'Not set' }}</td>
                    <td>{{ $employee->teams->first()?->name ?: 'Unassigned' }}</td>
                    <td><span class="badge {{ $employee->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.employees.edit', $employee) }}">Edit</a>
                        @if($employee->is_active)
                            <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="d-inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Deactivate this employee?')">Deactivate</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-5 text-secondary">No employees created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
