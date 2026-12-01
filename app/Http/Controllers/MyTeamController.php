<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\View\View;

class MyTeamController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->designationRecord?->permissions_configured) {
            abort_unless($user->hasPermission('teams'), 403);
        }

        if ($user->isSuperAdmin()) {
            return view('teams.my-team', [
                'isAdminView' => true,
                'teams' => collect(),
                'unassignedEmployees' => User::query()
                    ->unassignedEmployees()
                    ->orderBy('name')
                    ->get(['id', 'name', 'email', 'employee_id', 'designation', 'role', 'mobile']),
            ]);
        }

        abort_unless($user->isTeamLeader(), 404);

        $teams = $user->ledTeamsWithActiveMembers()
            ->with([
                'members' => fn (HasMany $query) => $query
                    ->where('is_active', true)
                    ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true))
                    ->with('user:id,name,email,employee_id,designation,role,mobile'),
            ])
            ->orderBy('name')
            ->get();

        abort_if($teams->isEmpty(), 404);

        return view('teams.my-team', [
            'isAdminView' => false,
            'teams' => $teams,
            'unassignedEmployees' => collect(),
        ]);
    }
}
