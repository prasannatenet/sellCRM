<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataAllocationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')->where('is_active', true)],
            'team_folder_id' => [
                'nullable',
                'integer',
                Rule::exists('teams', 'id')->whereNull('deleted_at'),
            ],
            'industry' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'city' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'unallocated' => ['nullable', 'in:1'],
            'lead_types' => ['nullable', 'array'],
            'lead_types.*' => ['required', 'distinct', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $baseQuery = Data::query()
            ->whereNotNull('owner_id')
            ->whereHas('owner', fn (Builder $ownerQuery) => $ownerQuery->whereIn('role', [
                User::ROLE_EMPLOYEE,
                User::ROLE_TEAM_LEADER,
            ]));
        if (! $user->isSuperAdmin()) {
            $baseQuery->where(function (Builder $query) use ($user): void {
                $query->where('owner_id', $user->getKey());

                if ($user->isTeamLeader()) {
                    $query
                        ->orWhereHas('allocatedTeam', fn (Builder $teamQuery) => $teamQuery
                            ->where('leader_id', $user->getKey()))
                        ->orWhereHas('owner.teamMemberships', fn (Builder $membershipQuery) => $membershipQuery
                            ->where('is_active', true)
                            ->whereHas('team', fn (Builder $teamQuery) => $teamQuery
                                ->where('leader_id', $user->getKey())
                                ->where('is_active', true)));
                }
            });
        }

        $query = clone $baseQuery;
        if (filled($validated['month'] ?? null)) {
            $monthStart = Carbon::createFromFormat('!Y-m', $validated['month']);
            $query
                ->where('data_month', '>=', $monthStart->format('Y-m-d'))
                ->where('data_month', '<', $monthStart->copy()->addMonth()->format('Y-m-d'));
        }

        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query
                    ->where('business_name', 'like', $pattern)
                    ->orWhere('contact_name', 'like', $pattern)
                    ->orWhere('phone_number', 'like', $pattern)
                    ->orWhere('business_number', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhereHas('owner', fn (Builder $ownerQuery) => $ownerQuery
                        ->where('name', 'like', $pattern)
                        ->orWhere('employee_id', 'like', $pattern));
            });
        }

        $leadTypes = array_values($validated['lead_types'] ?? []);
        if ($leadTypes !== []) {
            $query->whereIn('data_type', $leadTypes);
        }

        $unallocatedQuery = Data::query()
            ->visibleTo($user)
            ->whereNull('allocated_team_id');
        if ($user->isSuperAdmin()) {
            $unallocatedQuery->where(function (Builder $query): void {
                $query->whereNull('owner_id')
                    ->orWhereHas('owner', fn (Builder $ownerQuery) => $ownerQuery->whereNotIn('role', [
                        User::ROLE_EMPLOYEE,
                        User::ROLE_TEAM_LEADER,
                    ]));
            });
        } else {
            $unallocatedQuery->where('owner_id', $user->getKey());
        }
        if (filled($validated['month'] ?? null)) {
            $monthStart = Carbon::createFromFormat('!Y-m', $validated['month']);
            $unallocatedQuery
                ->where('data_month', '>=', $monthStart->format('Y-m-d'))
                ->where('data_month', '<', $monthStart->copy()->addMonth()->format('Y-m-d'));
        }
        if ($search !== '') {
            $unallocatedQuery->where(function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query
                    ->where('business_name', 'like', $pattern)
                    ->orWhere('contact_name', 'like', $pattern)
                    ->orWhere('phone_number', 'like', $pattern)
                    ->orWhere('business_number', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhereHas('owner', fn (Builder $ownerQuery) => $ownerQuery
                        ->where('name', 'like', $pattern)
                        ->orWhere('employee_id', 'like', $pattern));
            });
        }
        if ($leadTypes !== []) {
            $unallocatedQuery->whereIn('data_type', $leadTypes);
        }

        $teamFolderRows = (clone $query)
            ->whereNotNull('data.allocated_team_id')
            ->join('teams as allocation_teams', 'allocation_teams.id', '=', 'data.allocated_team_id')
            ->when(
                filled($validated['team_id'] ?? null),
                fn (Builder $query) => $query->where('data.allocated_team_id', $validated['team_id']),
            )
            ->select([
                'allocation_teams.id as team_id',
                'allocation_teams.name as team_name',
            ])
            ->selectRaw('COUNT(data.id) as data_count')
            ->groupBy('allocation_teams.id', 'allocation_teams.name')
            ->orderBy('allocation_teams.name')
            ->get();

        $employeeQuery = clone $query;
        if (filled($validated['team_id'] ?? null)) {
            $this->constrainToTeam($employeeQuery, (int) $validated['team_id']);
        }

        $folderRows = (clone $employeeQuery)
            ->whereNull('data.allocated_team_id')
            ->join('users as allocation_owners', 'allocation_owners.id', '=', 'data.owner_id')
            ->select([
                'allocation_owners.id',
                'allocation_owners.name',
                'allocation_owners.employee_id',
                'allocation_owners.role',
            ])
            ->selectRaw('COUNT(data.id) as data_count')
            ->groupBy(
                'allocation_owners.id',
                'allocation_owners.name',
                'allocation_owners.employee_id',
                'allocation_owners.role',
            )
            ->orderBy('allocation_owners.name')
            ->get();

        $selectedEmployee = null;
        if (filled($validated['employee_id'] ?? null)) {
            $visibleOwnerIds = (clone $baseQuery)
                ->whereNull('data.allocated_team_id')
                ->select('owner_id')
                ->distinct();
            $selectedEmployee = User::query()
                ->whereIn('id', $visibleOwnerIds)
                ->findOrFail($validated['employee_id']);
            $employeeQuery->where('owner_id', $selectedEmployee->getKey())
                ->whereNull('data.allocated_team_id');
        }

        $selectedTeam = null;
        if ($selectedEmployee === null && filled($validated['team_folder_id'] ?? null)) {
            $selectedTeam = Team::withTrashed()
                ->findOrFail($validated['team_folder_id']);
            $query->where('data.allocated_team_id', $selectedTeam->getKey());
        }

        $isUnallocatedFolder = ($validated['unallocated'] ?? null) === '1';
        abort_if($isUnallocatedFolder && ($selectedEmployee !== null || $selectedTeam !== null), 404);
        $selectedFolderQuery = $isUnallocatedFolder
            ? clone $unallocatedQuery
            : ($selectedEmployee ? clone $employeeQuery : ($selectedTeam ? clone $query : null));
        $totalAssigned = $selectedFolderQuery ? (clone $selectedFolderQuery)->count() : 0;
        $employeeFolderCount = (int) $folderRows->sum('data_count');
        $teams = Team::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedIndustry = $validated['industry'] ?? null;
        $selectedCity = $validated['city'] ?? null;
        abort_if($selectedFolderQuery === null && ($selectedIndustry !== null || $selectedCity !== null), 404);
        abort_if($selectedIndustry === null && $selectedCity !== null, 404);

        $industryFolders = collect();
        $unassignedIndustryCount = 0;
        $cityFolders = collect();
        $unassignedCityCount = 0;
        $selectedIndustryLabel = null;
        $selectedCityLabel = null;
        $records = null;

        if ($selectedFolderQuery !== null) {
            $industryFolders = (clone $selectedFolderQuery)
                ->whereNotNull('data.industry_id')
                ->join('industries as allocation_industries', 'allocation_industries.id', '=', 'data.industry_id')
                ->select(['allocation_industries.id as industry_id', 'allocation_industries.name as industry_name'])
                ->selectRaw('COUNT(data.id) as data_count')
                ->groupBy('allocation_industries.id', 'allocation_industries.name')
                ->orderBy('allocation_industries.name')
                ->get()
                ->map(fn ($industry): array => [
                    'industry' => (string) $industry->industry_id,
                    'label' => $industry->industry_name,
                    'count' => (int) $industry->data_count,
                ]);
            $unassignedIndustryCount = (clone $selectedFolderQuery)->whereNull('data.industry_id')->count();

            if ($selectedIndustry !== null) {
                if ($selectedIndustry === 'unassigned') {
                    $selectedIndustryLabel = 'Unassigned industry';
                    $industryQuery = (clone $selectedFolderQuery)->whereNull('data.industry_id');
                } else {
                    $industryFolder = $industryFolders->firstWhere('industry', $selectedIndustry);
                    abort_if($industryFolder === null, 404);
                    $selectedIndustryLabel = $industryFolder['label'];
                    $industryQuery = (clone $selectedFolderQuery)->where('data.industry_id', $selectedIndustry);
                }
                $totalAssigned = (clone $industryQuery)->count();

                $cityFolders = (clone $industryQuery)
                    ->whereNotNull('data.city_id')
                    ->join('cities as allocation_cities', 'allocation_cities.id', '=', 'data.city_id')
                    ->join('states as allocation_states', 'allocation_states.id', '=', 'allocation_cities.state_id')
                    ->select([
                        'allocation_cities.id as city_id',
                        'allocation_cities.name as city_name',
                        'allocation_states.name as state_name',
                    ])
                    ->selectRaw('COUNT(data.id) as data_count')
                    ->groupBy('allocation_cities.id', 'allocation_cities.name', 'allocation_states.name')
                    ->orderBy('allocation_cities.name')
                    ->get()
                    ->map(fn ($city): array => [
                        'city' => (string) $city->city_id,
                        'label' => "{$city->city_name}, {$city->state_name}",
                        'count' => (int) $city->data_count,
                    ]);
                $unassignedCityCount = (clone $industryQuery)->whereNull('data.city_id')->count();

                if ($selectedCity !== null) {
                    if ($selectedCity === 'unassigned') {
                        $selectedCityLabel = 'Unassigned city';
                        $industryQuery->whereNull('data.city_id');
                    } else {
                        $cityFolder = $cityFolders->firstWhere('city', $selectedCity);
                        abort_if($cityFolder === null, 404);
                        $selectedCityLabel = $cityFolder['label'];
                        $industryQuery->where('data.city_id', $selectedCity);
                    }

                    $totalAssigned = (clone $industryQuery)->count();
                    $records = $industryQuery
                        ->with([
                            'owner:id,name,employee_id,role',
                            'owner.teams' => fn (BelongsToMany $teamQuery) => $teamQuery
                                ->where('teams.is_active', true)
                                ->where('team_members.is_active', true),
                            'owner.ledTeams' => fn (HasMany $teamQuery) => $teamQuery->where('is_active', true),
                            'industry:id,name',
                            'city:id,name,state_id',
                            'city.state:id,name',
                        ])
                        ->orderBy('owner_id')
                        ->orderBy('id')
                        ->paginate(50)
                        ->withQueryString();
                }
            }
        }

        return view('data.allocations', [
            'records' => $records,
            'employeeFolders' => $folderRows,
            'teamFolders' => $teamFolderRows,
            'selectedEmployee' => $selectedEmployee,
            'selectedTeam' => $selectedTeam,
            'isUnallocatedFolder' => $isUnallocatedFolder,
            'unallocatedCount' => (clone $unallocatedQuery)->count(),
            'teams' => $teams,
            'employeeFolderCount' => $employeeFolderCount,
            'filters' => [
                'month' => $validated['month'] ?? '',
                'employee_id' => $validated['employee_id'] ?? '',
                'team_id' => $validated['team_id'] ?? '',
                'unallocated' => $isUnallocatedFolder,
                'lead_types' => $leadTypes,
                'search' => $search,
            ],
            'totalAssigned' => $totalAssigned,
            'industryFolders' => $industryFolders,
            'unassignedIndustryCount' => $unassignedIndustryCount,
            'cityFolders' => $cityFolders,
            'unassignedCityCount' => $unassignedCityCount,
            'selectedIndustry' => $selectedIndustry,
            'selectedIndustryLabel' => $selectedIndustryLabel,
            'selectedCity' => $selectedCity,
            'selectedCityLabel' => $selectedCityLabel,
        ]);
    }

    private function constrainToTeam(Builder $query, int $teamId): void
    {
        $query->where(function (Builder $query) use ($teamId): void {
            $query
                ->whereHas('owner.teamMemberships', fn (Builder $membershipQuery) => $membershipQuery
                    ->where('team_id', $teamId)
                    ->where('is_active', true)
                    ->whereHas('team', fn (Builder $teamQuery) => $teamQuery->where('is_active', true)))
                ->orWhereHas('owner.ledTeams', fn (Builder $teamQuery) => $teamQuery
                    ->whereKey($teamId)
                    ->where('is_active', true));
        });
    }
}
