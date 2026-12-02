@extends('layouts.crm')
@section('title', 'Allocated Data')
@section('content')
@php
    $leadTypeQuery = $filters['lead_types'] ? ['lead_types' => $filters['lead_types']] : [];
@endphp
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Allocated Data</h2>
        <p class="text-secondary mb-0">Browse data by its exact team allocation or current employee owner.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('data.distribution.create', array_filter([
            'month' => $filters['month'] ?: ($isUnallocatedFolder ? 'all' : now()->format('Y-m')),
            'industry' => $isUnallocatedFolder ? $selectedIndustry : null,
            'city' => $isUnallocatedFolder ? $selectedCity : null,
            'search' => $filters['search'] ?: null,
            ...$leadTypeQuery,
            'unallocated' => $isUnallocatedFolder ? 1 : null,
            'return_to' => 'allocations',
        ], fn ($value) => $value !== null)) }}" class="btn btn-primary">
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

{{-- <div class="alert alert-info">
    Team folders contain records explicitly allocated to that team and assigned to its leader. Older allocations made before team targets were recorded remain in the employee folders.
</div> --}}

<section class="crm-card p-3 mb-3">
    <form method="GET" action="{{ route('data.distribution.allocations') }}" class="row g-2 align-items-end">
        @if($selectedEmployee)
            <input type="hidden" name="employee_id" value="{{ $selectedEmployee->id }}">
        @endif
        @if($selectedTeam)
            <input type="hidden" name="team_folder_id" value="{{ $selectedTeam->id }}">
        @endif
        @if($isUnallocatedFolder)
            <input type="hidden" name="unallocated" value="1">
        @endif
        @if($selectedIndustry !== null)
            <input type="hidden" name="industry" value="{{ $selectedIndustry }}">
        @endif
        @if($selectedCity !== null)
            <input type="hidden" name="city" value="{{ $selectedCity }}">
        @endif
        <div class="col-md-2">
            <label class="form-label mb-1" for="allocation-month">Month</label>
            <input class="form-control" id="allocation-month" name="month" type="month" value="{{ $filters['month'] }}">
        </div>
        @if($selectedTeam)
            <div class="col-md-2">
                <label class="form-label mb-1" for="allocation-team-folder">Team folder</label>
                <input class="form-control" id="allocation-team-folder" value="{{ $selectedTeam->name }}" readonly>
            </div>
        @else
            <div class="col-md-2">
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
        {{-- <div class="col-md-3">
            <label class="form-label mb-1" for="allocation-lead-types">Lead types</label>
            <select class="form-select" id="allocation-lead-types" name="lead_types[]" multiple size="3">
                @foreach(\App\Models\Data::DATA_TYPE_COLORS as $leadType => $color)
                    <option value="{{ $leadType }}" @selected(in_array($leadType, $filters['lead_types'], true))>{{ $leadType }}</option>
                @endforeach
            </select>
            <div class="form-text">Select one or more lead types. Leave empty to show all types.</div>
        </div> --}}
        <div class="col-md-3">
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

@if($selectedEmployee || $selectedTeam || $isUnallocatedFolder)
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <a href="{{ route('data.distribution.allocations', array_filter([
                'month' => $filters['month'] ?: null,
                'team_id' => $filters['team_id'] ?: null,
                'search' => $filters['search'] ?: null,
                ...$leadTypeQuery,
            ], fn ($value) => $value !== null)) }}" class="btn btn-light btn-sm mb-2">
                <i class="bi bi-arrow-left me-1"></i> All folders
            </a>
            <h3 class="h5 mb-0">
                <i class="bi bi-folder2-open text-warning me-2"></i>{{ $isUnallocatedFolder ? 'Unallocated data' : ($selectedTeam?->name ?? $selectedEmployee?->name) }}
            </h3>
            @if($selectedTeam)
                <span class="small text-secondary">Team folder</span>
            @elseif($selectedEmployee?->employee_id)
                <span class="small text-secondary">{{ $selectedEmployee->employee_id }}</span>
            @endif
        </div>
        <span class="small text-secondary">{{ number_format($totalAssigned) }} {{ $isUnallocatedFolder ? 'unallocated' : 'allocated' }} {{ \Illuminate\Support\Str::plural('record', $totalAssigned) }}</span>
    </div>

    @if($selectedIndustry === null)
        <h3 class="h6 mb-2">Industry folders</h3>
        <div class="row g-3">
            @forelse($industryFolders as $folder)
                <div class="col-sm-6 col-lg-4 col-xl-3">
            <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, 'industry' => $folder['industry'], ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-info"></i><span><strong class="d-block">{{ $folder['label'] }}</strong><span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('record', $folder['count']) }}</span></span><i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            @empty
                <div class="col-12"><div class="crm-card p-4 text-secondary">No industry folders in this allocation.</div></div>
            @endforelse
            @if($unassignedIndustryCount > 0)
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, 'industry' => 'unassigned', ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-secondary"></i><span><strong class="d-block">Unassigned industry</strong><span class="small text-secondary">{{ number_format($unassignedIndustryCount) }} {{ \Illuminate\Support\Str::plural('record', $unassignedIndustryCount) }}</span></span><i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="d-flex align-items-center gap-3 mb-3">
            <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Industry folders</a>
            <h3 class="h5 mb-0"><i class="bi bi-folder2-open me-2 text-info"></i>{{ $selectedIndustryLabel }}</h3>
        </div>
        @if($selectedCity === null)
            <div class="small text-secondary mb-3">Choose a city to view its data.</div>
            <div class="row g-3">
                @forelse($cityFolders as $folder)
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, 'industry' => $selectedIndustry, 'city' => $folder['city'], ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                            <i class="bi bi-folder-fill fs-2 text-success"></i><span><strong class="d-block">{{ $folder['label'] }}</strong><span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('record', $folder['count']) }}</span></span><i class="bi bi-chevron-right ms-auto text-secondary"></i>
                        </a>
                    </div>
                @empty
                    <div class="col-12"><div class="crm-card p-4 text-secondary">No city folders in this industry allocation.</div></div>
                @endforelse
                @if($unassignedCityCount > 0)
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, 'industry' => $selectedIndustry, 'city' => 'unassigned', ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                            <i class="bi bi-folder-fill fs-2 text-secondary"></i><span><strong class="d-block">Unassigned city</strong><span class="small text-secondary">{{ number_format($unassignedCityCount) }} {{ \Illuminate\Support\Str::plural('record', $unassignedCityCount) }}</span></span><i class="bi bi-chevron-right ms-auto text-secondary"></i>
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="d-flex align-items-center gap-3 mb-3">
                <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'employee_id' => $selectedEmployee?->id, 'team_folder_id' => $selectedTeam?->id, 'unallocated' => $isUnallocatedFolder ? 1 : null, 'industry' => $selectedIndustry, ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> City folders</a>
                <h3 class="h5 mb-0"><i class="bi bi-folder2-open me-2 text-success"></i>{{ $selectedCityLabel }}</h3>
            </div>
        @endif
    @endif

@else
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h6 mb-0">Unallocated data</h3>
        <span class="small text-secondary">{{ number_format($unallocatedCount) }} {{ \Illuminate\Support\Str::plural('record', $unallocatedCount) }}</span>
    </div>
    @if($unallocatedCount > 0)
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route('data.distribution.allocations', array_filter(['month' => $filters['month'] ?: null, 'search' => $filters['search'] ?: null, 'unallocated' => 1, ...$leadTypeQuery], fn ($value) => $value !== null)) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                    <i class="bi bi-folder-fill fs-2 text-secondary"></i>
                    <span><strong class="d-block">Unallocated data</strong><span class="small text-secondary">Not assigned to an employee or team</span></span>
                    <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                </a>
            </div>
        </div>
    @endif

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
                        ...$leadTypeQuery,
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
                        ...$leadTypeQuery,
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

@if($selectedCity !== null)
<style>
    .allocation-data-table { min-width: 2600px; width: max-content; }
    .allocation-data-table th, .allocation-data-table td { white-space: nowrap; vertical-align: middle; }
    .allocation-data-table .allocation-notes { white-space: normal; min-width: 280px; max-width: 360px; overflow-wrap: anywhere; }
</style>
<div class="crm-card">
    <div class="table-responsive" tabindex="0" aria-label="Scrollable allocated data table">
        <table class="table align-middle mb-0 allocation-data-table">
            <thead class="table-light">
                <tr>
                    <th>Business</th><th>Serial No.</th><th>Unique Code</th><th>Month</th><th>Industry</th><th>Contact</th><th>Phone</th><th>Business No.</th>
                    <th>Website</th><th>LinkedIn</th><th>Facebook</th><th>Instagram</th><th>Email</th><th>Data Type</th>
                    <th>Calling Date</th><th>Meeting Start Date</th><th>Meeting Due Date</th><th>Meeting Date &amp; Time</th>
                    <th>Notes</th><th>City</th><th>Owner</th><th>Visible from</th><th>Visible through</th>
                    <th>{{ $isUnallocatedFolder ? 'Allocation status' : ($selectedTeam ? 'Allocated team' : 'Current team(s)') }}</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $dataRecord)
                    @php
                        $currentTeams = $dataRecord->owner
                            ? $dataRecord->owner->teams->merge($dataRecord->owner->ledTeams)->unique('id')->pluck('name')->implode(', ')
                            : '';
                    @endphp
                    <tr>
                        <td><strong class="d-block">{{ $dataRecord->business_name ?: 'Unnamed record' }}</strong></td>
                        <td>{{ $dataRecord->id }}</td>
                        <td><code>{{ $dataRecord->business_code }}</code></td>
                        <td>{{ $dataRecord->data_month?->format('M Y') ?? 'Unassigned' }}</td>
                        <td>{{ $dataRecord->industry?->name ?? 'Unassigned' }}</td>
                        <td>{{ $dataRecord->contact_name ?: '-' }}</td>
                        <td>{{ $dataRecord->phone_number ?: '-' }}</td>
                        <td>{{ $dataRecord->business_number ?: '-' }}</td>
                        <td>@if($dataRecord->website)<a href="{{ \Illuminate\Support\Str::startsWith($dataRecord->website, ['http://', 'https://']) ? $dataRecord->website : 'https://'.$dataRecord->website }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->website }}</a>@else-@endif</td>
                        <td>@if($dataRecord->linkedin_url)<a href="{{ $dataRecord->linkedin_url }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->linkedin_url }}</a>@else-@endif</td>
                        <td>@if($dataRecord->facebook)<a href="{{ $dataRecord->facebook }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->facebook }}</a>@else-@endif</td>
                        <td>@if($dataRecord->instagram)<a href="{{ $dataRecord->instagram }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->instagram }}</a>@else-@endif</td>
                        <td>@if($dataRecord->email)<a href="mailto:{{ $dataRecord->email }}">{{ $dataRecord->email }}</a>@else-@endif</td>
                        <td>{{ $dataRecord->data_type ?: 'New' }}</td>
                        <td>{{ $dataRecord->calling_date?->format('Y-m-d') ?? '-' }}</td>
                        <td>{{ $dataRecord->meeting_start_date?->format('Y-m-d') ?? '-' }}</td>
                        <td>{{ $dataRecord->meeting_due_date?->format('Y-m-d') ?? '-' }}</td>
                        <td>{{ $dataRecord->meeting_date?->format('Y-m-d') ?? '-' }} {{ $dataRecord->meeting_start ? substr($dataRecord->meeting_start, 0, 5) : '' }}{{ $dataRecord->meeting_end ? ' - '.substr($dataRecord->meeting_end, 0, 5) : '' }}</td>
                        <td class="allocation-notes">{{ $dataRecord->notes ?: '-' }}</td>
                        <td>{{ $dataRecord->city ? $dataRecord->city->name.($dataRecord->city->state ? ', '.$dataRecord->city->state->name : '') : 'Unassigned' }}</td>
                        <td>{{ $dataRecord->owner?->name ?? 'Unassigned' }}</td>
                        <td>{{ $dataRecord->visibility_from?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $dataRecord->visibility_until?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $isUnallocatedFolder ? 'Not distributed' : ($selectedTeam?->name ?? ($currentTeams !== '' ? $currentTeams : 'No active team')) }}</td>
                        <td><a href="{{ route('data.show', $dataRecord) }}" class="btn btn-sm btn-outline-primary">Full details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="25" class="text-center py-5 text-secondary">No {{ $isUnallocatedFolder ? 'unallocated' : 'allocated' }} data matches these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="crm-card p-3 mt-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div class="small text-secondary">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records</div>
        <div>{{ $records->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endif
@endsection
