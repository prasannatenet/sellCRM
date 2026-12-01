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
                    ->orWhereHas('owner', fn (Builder $ownerQuery) => $ownerQuery
                        ->where('name', 'like', $pattern)
                        ->orWhere('employee_id', 'like', $pattern));
            });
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

        $totalAssigned = $selectedEmployee
            ? (clone $employeeQuery)->count()
            : ($selectedTeam ? (clone $query)->count() : 0);
        $employeeFolderCount = (int) $folderRows->sum('data_count');
        $teams = Team::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
        $recordQuery = $selectedEmployee ? $employeeQuery : $query;
        $records = $selectedEmployee === null && $selectedTeam === null
            ? null
            : $recordQuery->with([
                'owner:id,name,employee_id,role',
                'owner.teams' => fn (BelongsToMany $teamQuery) => $teamQuery
                    ->where('teams.is_active', true)
                    ->where('team_members.is_active', true),
                'owner.ledTeams' => fn (HasMany $teamQuery) => $teamQuery
                    ->where('is_active', true),
                'industry:id,name',
                'city:id,name,state_id',
                'city.state:id,name',
            ])
                ->orderBy('owner_id')
                ->orderBy('id')
                ->paginate(50)
                ->withQueryString();

        return view('data.allocations', [
            'records' => $records,
            'employeeFolders' => $folderRows,
            'teamFolders' => $teamFolderRows,
            'selectedEmployee' => $selectedEmployee,
            'selectedTeam' => $selectedTeam,
            'teams' => $teams,
            'employeeFolderCount' => $employeeFolderCount,
            'filters' => [
                'month' => $validated['month'] ?? '',
                'employee_id' => $validated['employee_id'] ?? '',
                'team_id' => $validated['team_id'] ?? '',
                'search' => $search,
            ],
            'totalAssigned' => $totalAssigned,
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
