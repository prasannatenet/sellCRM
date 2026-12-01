@extends('layouts.crm')
@section('title', 'Edit Employee')
@section('content')
<div class="row">
    <div class="col-xl-9">
        <div class="crm-card p-4">
            <h2 class="h4 mb-4">Edit {{ $employee->name }}</h2>
            @if($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('admin.employees.update', $employee) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Employee Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name', $employee->name) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Employee ID <span class="text-danger">*</span></label><input class="form-control" name="employee_id" value="{{ old('employee_id', $employee->employee_id) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Mobile Number <span class="text-danger">*</span></label><input class="form-control" name="mobile" value="{{ old('mobile', $employee->mobile) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" class="form-control" name="email" value="{{ old('email', $employee->email) }}" required></div>
                    <div class="col-md-12"><label class="form-label">Address <span class="text-secondary">(optional)</span></label><textarea class="form-control" name="address" rows="3">{{ old('address', $employee->address) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Designation <span class="text-danger">*</span></label><select class="form-select" name="designation_id" required><option value="">Select designation</option>@foreach($designations as $designation)<option value="{{ $designation->id }}" {{ old('designation_id', $employee->designation_id) == $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">New Password <span class="text-secondary">(optional)</span></label><input type="password" class="form-control" name="password" minlength="8"></div>
                    <div class="col-md-6"><label class="form-label">Confirm New Password</label><input type="password" class="form-control" name="password_confirmation" minlength="8"></div>
                </div>
                @if($employee->designationRecord?->permissions_configured)
                    <div class="alert alert-info mt-4 mb-0">Tab access is managed by the {{ $employee->designationRecord->name }} designation.</div>
                @elseif($membership)
                    <hr class="my-4">
                    <h3 class="h6 mb-3">Permitted Tabs</h3>
                    @php $selectedPermissionIds = old('permission_ids', $membership->permissions->pluck('id')->all()); @endphp
                    <div class="permission-group">
                        <div class="row g-2">
                            @foreach($permissions as $permission)
                                <div class="col-md-4">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" {{ in_array($permission->id, $selectedPermissionIds) ? 'checked' : '' }}>
                                        <span class="form-check-label">{{ $permission->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    {{-- <div class="alert alert-info mt-4 mb-0">Assign this employee to a team from Team Management before configuring permissions.</div> --}}
                @endif
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('admin.employees.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
