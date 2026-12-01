<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.teams.index', [
            'teams' => Team::with(['leader', 'members.user'])
                ->latest()
                ->paginate(15),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.teams.create', [
            'availableEmployees' => User::query()
                ->leftJoin('designations', 'users.designation_id', '=', 'designations.id')
                ->select('users.*')
                ->selectRaw('COALESCE(designations.handles_team, 0) as designation_handles_team')
                ->where('users.role', User::ROLE_EMPLOYEE)
                ->where('users.is_active', true)
                ->whereDoesntHave(
                    'teamMemberships',
                    fn ($query) => $query->where('is_active', true)->whereHas('team'),
                )
                ->orderBy('users.name')
                ->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:teams,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_EMPLOYEE)
                    ->where('is_active', true)
                    ->whereNotIn(
                        'id',
                        TeamMember::query()
                            ->select('user_id')
                            ->where('is_active', true)
                            ->whereHas('team'),
                    ),
            ],
            'leader_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_EMPLOYEE)
                    ->where('is_active', true)
                    ->whereIn(
                        'designation_id',
                        Designation::query()->select('id')->where('handles_team', true),
                    ),
            ],
        ]);

        $leaderId = $validated['leader_id'] ?? null;
        if ($leaderId !== null && ! in_array((int) $leaderId, array_map('intval', $validated['employee_ids']), true)) {
            return back()
                ->withErrors(['leader_id' => 'Choose the team leader from the selected employees.'])
                ->withInput();
        }

        DB::transaction(function () use ($validated, $leaderId) {
            $team = Team::create([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'description' => $validated['description'] ?? null,
                'leader_id' => $leaderId,
                'is_active' => true,
            ]);

            $employees = User::whereIn('id', $validated['employee_ids'])->get();
            foreach ($employees as $employee) {
                $isTeamLeader = $leaderId !== null && $employee->id === (int) $leaderId;
                if ($isTeamLeader) {
                    $employee->update(['role' => User::ROLE_TEAM_LEADER]);
                }

                $membership = TeamMember::create([
                    'team_id' => $team->id,
                    'user_id' => $employee->id,
                    'is_team_leader' => $isTeamLeader,
                    'is_active' => true,
                ]);

                if ($isTeamLeader && ! $employee->designationRecord?->permissions_configured) {
                    $leaderPermissions = Permission::whereIn('slug', [
                        'dashboard',
                        'data',
                        'followups',
                        'calls',
                        'reports',
                        'live_activity',
                        'notifications',
                    ])->pluck('id');
                    $membership->permissions()->sync($leaderPermissions);
                }
            }
        });

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Team $team)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.teams.show', [
            'team' => $team->load(['leader', 'members.user.designationRecord', 'members.permissions']),
            'permissions' => Permission::orderBy('group')->orderBy('name')->get(),
            'availableEmployees' => User::query()
                ->where('role', User::ROLE_EMPLOYEE)
                ->where('is_active', true)
                ->whereDoesntHave(
                    'teamMemberships',
                    fn ($query) => $query->where('is_active', true)->whereHas('team'),
                )
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Team $team)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $team->delete();

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team deactivated.');
    }

    public function storeMember(Request $request, Team $team)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'employee_id' => ['nullable', 'string', 'max:50', 'unique:users,employee_id'],
            'role' => ['required', Rule::in([User::ROLE_TEAM_LEADER, User::ROLE_EMPLOYEE])],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($validated, $team) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'mobile' => $validated['mobile'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'is_active' => true,
            ]);

            $membership = TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
                'is_team_leader' => $validated['role'] === User::ROLE_TEAM_LEADER,
                'is_active' => true,
            ]);

            $membership->permissions()->sync($validated['permission_ids'] ?? []);

            if ($membership->is_team_leader) {
                $team->update(['leader_id' => $user->id]);
            }
        });

        return redirect()->route('admin.teams.show', $team)
            ->with('success', 'Team member created and permissions assigned.');
    }

    public function assignEmployee(Request $request, Team $team)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_EMPLOYEE)
                    ->where('is_active', true)
                    ->whereNotIn(
                        'id',
                        TeamMember::query()
                            ->select('user_id')
                            ->where('is_active', true)
                            ->whereHas('team'),
                    ),
            ],
        ]);

        TeamMember::updateOrCreate(
            [
                'team_id' => $team->id,
                'user_id' => $validated['employee_id'],
            ],
            [
                'is_team_leader' => false,
                'is_active' => true,
            ],
        );

        return redirect()->route('admin.teams.show', $team)
            ->with('success', 'Employee added to the team.');
    }

    public function updatePermissions(Request $request, Team $team, TeamMember $member)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($member->team_id === $team->id, 404);
        abort_if($member->user->designationRecord?->permissions_configured, 403);

        $validated = $request->validate([
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $member->permissions()->sync($validated['permission_ids'] ?? []);

        return redirect()->route('admin.teams.show', $team)
            ->with('success', 'Permissions updated.');
    }
}
