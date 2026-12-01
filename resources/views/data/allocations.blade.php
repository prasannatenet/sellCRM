@extends('layouts.crm')
@section('title', 'Allocated Data')
@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Allocated Data</h2>
        <p class="text-secondary mb-0">Browse data by its exact team allocation or current employee owner.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('data.distribution.create', ['month' => $filters['month'] ?: now()->format('Y-m'), 'return_to' => 'allocations']) }}" class="btn btn-primary">
            <i class="bi bi-share me-1"></i> Distribute data
        </a>
        <a href="{{ route('data.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-folder2-open me-1"></i> Browse Data
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="alert alert-info">
    Team folders contain records explicitly allocated to that team and assigned to its leader. Older allocations made before team targets were recorded remain in the employee folders.
</div>

<section class="crm-card p-3 mb-3">
    <form method="GET" action="{{ route('data.distribution.allocations') }}" class="row g-2 align-items-end">
        @if($selectedEmployee)
            <input type="hidden" name="employee_id" value="{{ $selectedEmployee->id }}">
        @endif
        @if($selectedTeam)
            <input type="hidden" name="team_folder_id" value="{{ $selectedTeam->id }}">
        @endif
        <div class="col-md-3">
            <label class="form-label mb-1" for="allocation-month">Month</label>
            <input class="form-control" id="allocation-month" name="month" type="month" value="{{ $filters['month'] }}">
        </div>
        @if($selectedTeam)
            <div class="col-md-3">
                <label class="form-label mb-1" for="allocation-team-folder">Team folder</label>
                <input class="form-control" id="allocation-team-folder" value="{{ $selectedTeam->name }}" readonly>
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label mb-1" for="allocation-team">Team</label>
                <select class="form-select" id="allocation-team" name="team_id">
                    <option value="">All teams</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}" @selected((string) $filters['team_id'] === (string) $team->id)>
                            {{ $team->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-4">
            <label class="form-label mb-1" for="allocation-search">Search</label>
            <input
                class="form-control"
                id="allocation-search"
                name="search"
                type="search"
                value="{{ $filters['search'] }}"
                placeholder="{{ $selectedEmployee ? 'Business name' : 'Business or employee' }}"
            >
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i></button>
            <a
                href="{{ route('data.distribution.allocations', array_filter([
                    'employee_id' => $selectedEmployee?->id,
                    'team_folder_id' => $selectedTeam?->id,
                ], fn ($value) => $value !== null)) }}"
                class="btn btn-light"
                aria-label="Clear filters"
            >
                <i class="bi bi-x-lg"></i>
            </a>
        </div>
    </form>
</section>

@if($selectedEmployee || $selectedTeam)
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <a href="{{ route('data.distribution.allocations', array_filter([
                'month' => $filters['month'] ?: null,
                'team_id' => $filters['team_id'] ?: null,
                'search' => $filters['search'] ?: null,
            ], fn ($value) => $value !== null)) }}" class="btn btn-light btn-sm mb-2">
                <i class="bi bi-arrow-left me-1"></i> All folders
            </a>
            <h3 class="h5 mb-0">
                <i class="bi bi-folder2-open text-warning me-2"></i>{{ $selectedTeam?->name ?? $selectedEmployee->name }}
            </h3>
            @if($selectedTeam)
                <span class="small text-secondary">Team folder</span>
            @elseif($selectedEmployee->employee_id)
                <span class="small text-secondary">{{ $selectedEmployee->employee_id }}</span>
            @endif
        </div>
        <span class="small text-secondary">{{ number_format($totalAssigned) }} allocated {{ \Illuminate\Support\Str::plural('record', $totalAssigned) }}</span>
    </div>

    <div class="crm-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Business / Data ID</th>
                        <th>Month</th>
                        <th>Industry</th>
                        <th>City</th>
                        <th>Visible from</th>
                        <th>Visible through</th>
                        <th>{{ $selectedTeam ? 'Allocated team' : 'Current team(s)' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $dataRecord)
                        @php
                            $currentTeams = $dataRecord->owner->teams
                                ->merge($dataRecord->owner->ledTeams)
                                ->unique('id')
                                ->pluck('name')
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td>
                                <strong class="d-block">{{ $dataRecord->business_name ?: 'Unnamed record' }}</strong>
                                <span class="small text-secondary">#{{ $dataRecord->id }}</span>
                            </td>
                            <td>{{ $dataRecord->data_month?->format('M Y') ?? 'Unassigned' }}</td>
                            <td>{{ $dataRecord->industry?->name ?? 'Unassigned' }}</td>
                            <td>
                                @if($dataRecord->city)
                                    {{ $dataRecord->city->name }}{{ $dataRecord->city->state ? ', '.$dataRecord->city->state->name : '' }}
                                @else
                                    Unassigned
                                @endif
                            </td>
                            <td>{{ $dataRecord->visibility_from?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $dataRecord->visibility_until?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $selectedTeam?->name ?? ($currentTeams !== '' ? $currentTeams : 'No active team') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-secondary">No allocated data matches these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="crm-card p-3 mt-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="small text-secondary">
                Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records
            </div>
            <div>{{ $records->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
@else
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h6 mb-0">Team folders</h3>
        <span class="small text-secondary">
            {{ number_format($teamFolders->sum('data_count')) }} allocated {{ \Illuminate\Support\Str::plural('record', $teamFolders->sum('data_count')) }}
        </span>
    </div>

    <div class="row g-3 mb-4">
        @forelse($teamFolders as $teamFolder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a
                    href="{{ route('data.distribution.allocations', array_filter([
                        'month' => $filters['month'] ?: null,
                        'search' => $filters['search'] ?: null,
                        'team_folder_id' => $teamFolder->team_id,
                    ], fn ($value) => $value !== null)) }}"
                    class="crm-card p-4 d-flex flex-column gap-3 h-100 text-decoration-none text-reset"
                >
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-folder-fill fs-2 text-warning"></i>
                        <span>
                            <strong class="d-block">{{ $teamFolder->team_name }}</strong>
                            <span class="small text-secondary">Team folder</span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </div>
                    <span class="small text-secondary">
                        {{ number_format($teamFolder->data_count) }} {{ \Illuminate\Support\Str::plural('record', $teamFolder->data_count) }}
                    </span>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="crm-card p-4 text-secondary">No team folders have allocated data for these filters.</div>
            </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h6 mb-0">Employee folders</h3>
        <span class="small text-secondary">{{ number_format($employeeFolderCount) }} allocated {{ \Illuminate\Support\Str::plural('record', $employeeFolderCount) }}</span>
    </div>

    <div class="row g-3">
        @forelse($employeeFolders as $employeeFolder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a
                    href="{{ route('data.distribution.allocations', array_filter([
                        'month' => $filters['month'] ?: null,
                        'team_id' => $filters['team_id'] ?: null,
                        'search' => $filters['search'] ?: null,
                        'employee_id' => $employeeFolder->id,
                    ], fn ($value) => $value !== null)) }}"
                    class="crm-card p-4 d-flex flex-column gap-3 h-100 text-decoration-none text-reset"
                >
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-folder-fill fs-2 text-warning"></i>
                        <span>
                            <strong class="d-block">{{ $employeeFolder->name }}</strong>
                            <span class="small text-secondary">
                                {{ $employeeFolder->employee_id ?: str_replace('_', ' ', $employeeFolder->role) }}
                            </span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </div>
                    <span class="small text-secondary">
                        {{ number_format($employeeFolder->data_count) }} {{ \Illuminate\Support\Str::plural('record', $employeeFolder->data_count) }}
                    </span>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="crm-card p-4 text-secondary">No employee folders have allocated data for these filters.</div>
            </div>
        @endforelse
    </div>
@endif
@endsection
