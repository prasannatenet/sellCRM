@extends('layouts.crm')
@section('title', 'Create Team')
@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="crm-card p-4">
            <h2 class="h4 mb-4">Create a new team</h2>
            @if($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('admin.teams.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label">Team Name</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Team Code</label><input class="form-control" name="code" value="{{ old('code') }}" required></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3">{{ old('description') }}</textarea></div>
                </div>
                <hr class="my-4">
                <h3 class="h6 mb-3">Select Employees</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="employee_ids">Employees to add to this team</label>
                        <select class="form-select" name="employee_ids[]" id="employee_ids" multiple size="7" required>
                            @foreach($availableEmployees as $employee)
                                <option
                                    value="{{ $employee->id }}"
                                    data-can-lead="{{ $employee->designation_handles_team ? 'true' : 'false' }}"
                                    {{ in_array($employee->id, old('employee_ids', [])) ? 'selected' : '' }}
                                >
                                    {{ $employee->name }}{{ $employee->employee_id ? ' ('.$employee->employee_id.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Select one or more unassigned employees. Hold Ctrl to select multiple employees.</div>
                        @if($availableEmployees->isEmpty())
                            <div class="text-secondary mt-2">No unassigned employees are available.</div>
                        @endif
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="leader_id">Team Leader <span class="text-secondary">(optional)</span></label>
                        <select class="form-select" name="leader_id" id="leader_id">
                            <option value="">No team leader</option>
                        </select>
                        <div class="form-text">Choose a selected employee whose designation is allowed to handle teams.</div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('admin.teams.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary">Create Team</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    const employeeSelect = document.getElementById('employee_ids');
    const leaderSelect = document.getElementById('leader_id');
    const previousLeaderId = @json(old('leader_id'));

    function updateTeamLeaderOptions() {
        const selectedEmployees = Array.from(employeeSelect.selectedOptions)
            .filter((employee) => employee.dataset.canLead === 'true');
        const selectedLeaderId = leaderSelect.value || previousLeaderId;

        leaderSelect.replaceChildren(new Option('No team leader', ''));
        selectedEmployees.forEach((employee) => {
            leaderSelect.add(new Option(employee.textContent.trim(), employee.value));
        });

        if (selectedEmployees.some((employee) => employee.value === selectedLeaderId)) {
            leaderSelect.value = selectedLeaderId;
        }
    }

    employeeSelect.addEventListener('change', updateTeamLeaderOptions);
    updateTeamLeaderOptions();
</script>
@endsection
