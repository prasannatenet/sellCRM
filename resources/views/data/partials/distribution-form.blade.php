<div class="alert alert-light border mb-3">
    <strong>Selected data:</strong>
    {{ number_format($scopeCount) }} {{ \Illuminate\Support\Str::plural('record', $scopeCount) }} match this folder{{ $scope['status'] !== '' || $scope['search'] !== '' ? ' and its current filters' : '' }}.
</div>

@if($scopeCount === 0)
    <div class="alert alert-info mb-0">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <span>No records are available in this selection. Records already moved to team members cannot be distributed again from here.</span>
            <button type="button" class="btn btn-secondary" disabled aria-disabled="true">
                <i class="bi bi-check2-circle me-1"></i> Already distributed
            </button>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('data.distribution.store') }}" class="data-distribution-form">
        @csrf
        <input type="hidden" name="month" value="{{ $scope['month'] }}">
        @if($returnToAllocations ?? false)
            <input type="hidden" name="return_to" value="allocations">
        @endif
        @if($scope['industry'] !== null)
            <input type="hidden" name="industry" value="{{ $scope['industry'] }}">
        @endif
        @if($scope['city'] !== null)
            <input type="hidden" name="city" value="{{ $scope['city'] }}">
        @endif
        @if($scope['status'] !== '')
            <input type="hidden" name="status" value="{{ $scope['status'] }}">
        @endif
        @if($scope['search'] !== '')
            <input type="hidden" name="search" value="{{ $scope['search'] }}">
        @endif

        @if($isSuperAdmin)
            <div class="border rounded p-3 mb-3">
                <h3 class="h6 mb-1">Employee visibility period</h3>
                <p class="small text-secondary">Leave both dates blank to use the default 30 days from today.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="visibility-from">Visible from</label>
                        <input class="form-control" id="visibility-from" name="visibility_from" type="date" value="{{ old('visibility_from', $distributionInput['visibility_from'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="visibility-until">Visible through</label>
                        <input class="form-control" id="visibility-until" name="visibility_until" type="date" value="{{ old('visibility_until', $distributionInput['visibility_until'] ?? '') }}">
                    </div>
                </div>
            </div>
        @endif

        @if($isTeamLeader)
            <input type="hidden" name="target_type" value="employees">
            <div class="alert alert-info">
                You can allocate data assigned to you by your Admin or head to active members of teams you lead.
            </div>
        @else
            <div class="mb-3">
                <label class="form-label" for="distribution-target-type">Distribute to</label>
                <select class="form-select" id="distribution-target-type" name="target_type" required>
                    <option value="team" @selected(old('target_type', $distributionInput['target_type'] ?? 'team') === 'team')>A team</option>
                    <option value="employees" @selected(old('target_type', $distributionInput['target_type'] ?? null) === 'employees')>Selected employees</option>
                </select>
            </div>

            <div class="mb-3" data-distribution-team-field>
                <label class="form-label" for="distribution-team-id">Team</label>
                <select class="form-select" id="distribution-team-id" name="team_id">
                    <option value="">Choose a team</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}" @selected((string) old('team_id', $distributionInput['team_id'] ?? '') === (string) $team->id)>
                            {{ $team->name }} (leader: {{ $team->leader->name }})
                        </option>
                    @endforeach
                </select>
                <div class="form-text">
                    {{ $teams->isEmpty() ? 'No active teams with an active leader are available.' : 'All data allocated to a team is assigned to that team’s leader.' }}
                </div>
            </div>
        @endif

        <div class="mb-3" data-distribution-employees-field>
            <label class="form-label" for="distribution-employee-ids">{{ $isTeamLeader ? 'Team members' : 'Employees' }}</label>
            <select class="form-select" id="distribution-employee-ids" name="employee_ids[]" multiple size="7">
                @foreach($employees as $employee)
                    <option
                        value="{{ $employee->id }}"
                        @selected(in_array((string) $employee->id, array_map('strval', old('employee_ids', $distributionInput['employee_ids'] ?? [])), true))
                    >{{ $employee->name }}{{ $employee->employee_id ? ' ('.$employee->employee_id.')' : '' }}</option>
                @endforeach
            </select>
            <div class="form-text">
                @if($isTeamLeader)
                    Choose active members of teams you lead. Records are split evenly across your selection.
                @else
                    Choose one or more employees. Records are split evenly across your selection.
                @endif
            </div>
        </div>

        @if($scope['city'] !== null)
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="distribution-allocation-mode">Quantity</label>
                    <select class="form-select" id="distribution-allocation-mode" name="allocation_mode" required>
                        <option value="all" @selected(old('allocation_mode', $distributionInput['allocation_mode'] ?? 'all') === 'all')>All matching data</option>
                        <option value="count" @selected(old('allocation_mode', $distributionInput['allocation_mode'] ?? null) === 'count')>Specific number</option>
                    </select>
                </div>
                <div class="col-md-4" data-distribution-count-field>
                    <label class="form-label" for="distribution-count">Number of records</label>
                    <input
                        class="form-control"
                        id="distribution-count"
                        name="count"
                        type="number"
                        min="1"
                        max="{{ $scopeCount }}"
                        value="{{ old('count', $distributionInput['count'] ?? '') }}"
                        placeholder="Up to {{ $scopeCount }}"
                    >
                </div>
            </div>
            <div class="form-text mt-2">A specific number is the total across all recipients; the newest matching records are selected first.</div>
        @else
            <input type="hidden" name="allocation_mode" value="all">
            @unless($isTeamLeader)
                <div class="form-text">Team allocations go to the selected team leader; employee allocations are split evenly across your selection.</div>
            @endunless
        @endif

        <div class="alert alert-warning mt-4 mb-3">
            @if($isTeamLeader)
                This will move the selected records out of your data and assign them to the selected team members.
            @else
                This will change the owner of every selected record, including records currently assigned to another user.
            @endif
        </div>
        <div class="d-flex justify-content-end">
            <button
                type="submit"
                class="btn btn-outline-primary me-2"
                formaction="{{ route('data.distribution.preview') }}"
                data-distribution-preview
            >
                <i class="bi bi-eye me-1"></i> Preview allocation
            </button>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-share me-1"></i> Distribute data
            </button>
        </div>
    </form>
    <div data-allocation-preview aria-live="polite">
        @isset($allocationPreview)
            @include('data.partials.distribution-preview', [
                'allocationPreview' => $allocationPreview,
                'allocationTitle' => 'Allocation preview',
            ])
        @endisset
    </div>
@endif
