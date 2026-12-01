<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyLeadsController extends Controller
{
    private const TRACKED_TYPES = ['Qualified Leads', 'Cold Leads', 'Warm Leads'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeWorkforce($user);
        abort_unless($user->hasPermission('data') || $user->hasPermission('calls') || $user->isTeamLeader(), 403);

        $teamIds = $user->isTeamLeader() ? $user->ledTeams()->where('is_active', true)->pluck('id') : collect();
        $employeeIds = $user->isTeamLeader() ? $this->activeMemberIds($teamIds) : collect([$user->id]);
        $leadTypeChanges = EmployeeDataActivity::query()
            ->whereIn('user_id', $employeeIds)->where('event_type', 'lead_type')->select('data_id')->distinct();
        $sharedLeads = EmployeeDataActivity::query()
            ->whereIn('user_id', $employeeIds)->where('event_type', 'lead_shared')->select('data_id')->distinct();

        $leadsQuery = Data::query()->whereIn('data_type', self::TRACKED_TYPES)->visibleTo($user);

        if ($user->isTeamLeader()) {
            $leadsQuery->whereIn('id', $sharedLeads)->where(function (Builder $query) use ($employeeIds, $teamIds): void {
                $query->whereIn('owner_id', $employeeIds)->orWhereIn('allocated_team_id', $teamIds);
            });
        } else {
            $this->employeeDataScope($leadsQuery, $user)->whereIn('id', $leadTypeChanges);
        }

        $statusTotals = (clone $leadsQuery)->selectRaw('data_type, COUNT(*) as total')->groupBy('data_type')->pluck('total', 'data_type');
        $shareableTotal = ! $user->isTeamLeader() && $user->teamMemberships()
            ->where('is_active', true)->whereHas('team', fn (Builder $team) => $team->where('is_active', true)->whereNotNull('leader_id'))
            ->exists() ? (clone $leadsQuery)->count() : 0;
        $sharedTotal = $shareableTotal > 0
            ? EmployeeDataActivity::query()->where('user_id', $user->id)->where('event_type', 'lead_shared')
                ->whereIn('data_id', (clone $leadsQuery)->select('id'))->distinct('data_id')->count('data_id')
            : 0;
        $leads = $leadsQuery->with(['industry:id,name', 'city:id,name', 'owner:id,name'])
            ->orderBy('data_type')->orderBy('business_name')->paginate(25)->withQueryString();
        $pageLeadIds = $leads->getCollection()->modelKeys();
        $sharedIds = EmployeeDataActivity::query()->whereIn('user_id', $employeeIds)
            ->where('event_type', 'lead_shared')->whereIn('data_id', $pageLeadIds)
            ->pluck('data_id')->map(fn ($id): int => (int) $id)->unique()->all();

        return view('my-leads.index', [
            'leads' => $leads,
            'statusTotals' => $statusTotals,
            'totalLeads' => $statusTotals->sum(),
            'isTeamLeaderView' => $user->isTeamLeader(),
            'canShareLeads' => $shareableTotal > 0,
            'shareableTotal' => $shareableTotal,
            'unsharedTotal' => max(0, $shareableTotal - $sharedTotal),
            'sharedIds' => $sharedIds,
        ]);
    }

    public function share(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeWorkforce($user);
        abort_if($user->isTeamLeader(), 403);
        abort_unless($user->teamMemberships()->where('is_active', true)
            ->whereHas('team', fn (Builder $team) => $team->where('is_active', true)->whereNotNull('leader_id'))->exists(), 403,
        );

        $leadTypeChanges = EmployeeDataActivity::query()->where('user_id', $user->id)
            ->where('event_type', 'lead_type')->select('data_id')->distinct();
        $eligibleLeads = Data::query()->whereIn('data_type', self::TRACKED_TYPES)->visibleTo($user);
        $this->employeeDataScope($eligibleLeads, $user)->whereIn('id', $leadTypeChanges);
        $leadIds = $eligibleLeads->pluck('id');

        $alreadyShared = EmployeeDataActivity::query()->where('user_id', $user->id)
            ->where('event_type', 'lead_shared')->whereIn('data_id', $leadIds)->pluck('data_id')->map(fn ($id): int => (int) $id)->all();
        $newShares = 0;
        foreach ($leadIds as $leadId) {
            EmployeeDataActivity::query()->firstOrCreate([
                'user_id' => $user->id,
                'data_id' => $leadId,
                'event_type' => 'lead_shared',
            ], ['occurred_at' => now()]);
            if (! in_array((int) $leadId, $alreadyShared, true)) {
                $newShares++;
            }
        }

        return back()->with('success', $leadIds->count()
            ? ($newShares ? $newShares.' new lead(s) shared with your team leader.' : 'All eligible leads are already shared with your team leader.')
            : 'There are no eligible leads to share.');
    }

    private function activeMemberIds($teamIds)
    {
        return User::query()
            ->whereHas('teamMemberships', fn (Builder $membership) => $membership->where('is_active', true)
                ->whereIn('team_id', $teamIds)->whereHas('team', fn (Builder $team) => $team->where('is_active', true)))
            ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, 'admin', 'head'])
            ->where(function (Builder $query): void {
                $query->whereNull('designation')->orWhere(function (Builder $query): void {
                    $query->whereRaw('LOWER(designation) NOT LIKE ?', ['%admin%'])
                        ->whereRaw('LOWER(designation) NOT LIKE ?', ['%head%']);
                });
            })
            ->whereDoesntHave('designationRecord', fn (Builder $designation) => $designation
                ->whereRaw('LOWER(name) LIKE ?', ['%admin%'])->orWhereRaw('LOWER(name) LIKE ?', ['%head%']))
            ->pluck('id');
    }

    private function employeeDataScope(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('owner_id', $user->id)
                ->orWhereHas('allocatedTeam', fn (Builder $team) => $team
                    ->where('is_active', true)
                    ->where(function (Builder $team) use ($user): void {
                        $team->where('leader_id', $user->id)
                            ->orWhereHas('members', fn (Builder $members) => $members
                                ->where('user_id', $user->id)->where('is_active', true));
                    }));
        });
    }

    private function authorizeWorkforce(User $user): void
    {
        $designation = strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        abort_if($user->isSuperAdmin() || in_array($user->role, ['admin', 'head'], true)
            || str_contains($designation, 'admin') || str_contains($designation, 'head'), 404);
    }
}
