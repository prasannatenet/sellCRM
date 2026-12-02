<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MyLeadsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeWorkforce($user);
        abort_unless($user->hasPermission('data') || $user->hasPermission('calls') || $user->isTeamLeader(), 403);
        $trackedTypes = $this->trackedLeadTypes();
        $canManageLeadSharing = $user->canShareLeads();

        $teamIds = $user->isTeamLeader() ? $user->ledTeams()->where('is_active', true)->pluck('id') : collect();
        $employeeIds = $user->isTeamLeader() ? $this->activeMemberIds($teamIds) : collect([$user->id]);
        $leadTypeChanges = EmployeeDataActivity::query()
            ->whereIn('user_id', $employeeIds)->where('event_type', 'lead_type')
            ->whereIn('data_type', $trackedTypes)->select('data_id')->distinct();
        $sharedLeads = EmployeeDataActivity::query()
            ->where('event_type', 'lead_shared')
            ->where(function (Builder $shared) use ($user, $employeeIds): void {
                $shared->where('recipient_user_id', $user->id)
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('recipient_user_id')->whereIn('user_id', $employeeIds));
            })->select('data_id')->distinct();
        $pendingRequests = $user->isTeamLeader() && $canManageLeadSharing
            ? EmployeeDataActivity::query()
                ->where('event_type', 'lead_share_requested')
                ->where('recipient_user_id', $user->id)
                ->whereHas('data', fn (Builder $data) => $data->visibleTo($user))
                ->with(['data:id,business_name,business_code,data_type,owner_id,industry_id,city_id', 'user:id,name'])
                ->latest('occurred_at')
                ->paginate(20, ['*'], 'requests_page')
            : collect();

        $leadsQuery = Data::query()->visibleTo($user);

        if ($user->isTeamLeader()) {
            $leadsQuery->whereIn('id', $sharedLeads)->whereIn('id', $leadTypeChanges);
        } else {
            $leadsQuery->whereIn('id', $leadTypeChanges);
        }

        $statusTotals = (clone $leadsQuery)->selectRaw('data_type, COUNT(*) as total')->groupBy('data_type')->pluck('total', 'data_type');
        $teamIdsForSharing = ! $user->isTeamLeader()
            ? $user->teamMemberships()->where('is_active', true)->whereHas('team', fn (Builder $team) => $team->where('is_active', true))->pluck('team_id')
            : collect();
        $shareRecipients = ! $user->isTeamLeader()
            ? User::query()->where('is_active', true)
                ->whereHas('ledTeams', fn (Builder $team) => $team->where('is_active', true)->whereIn('id', $teamIdsForSharing))
                ->orderBy('name')->get(['id', 'name'])
            : collect();
        $eligibleLeadsQuery = clone $leadsQuery;
        $shareableTotal = $canManageLeadSharing && $shareRecipients->isNotEmpty() ? $eligibleLeadsQuery->count() : 0;
        $alreadyRequestedIds = $shareableTotal > 0
            ? EmployeeDataActivity::query()->where('user_id', $user->id)
                ->whereIn('event_type', ['lead_share_requested', 'lead_shared'])
                ->whereIn('data_id', (clone $eligibleLeadsQuery)->select('id'))
                ->pluck('data_id')->map(fn ($id): int => (int) $id)->unique()->all()
            : [];
        $sharedTotal = count($alreadyRequestedIds);
        $leads = $leadsQuery->with(['industry:id,name', 'city:id,name', 'owner:id,name'])
            ->orderBy('data_type')->orderBy('business_name')->paginate(25)->withQueryString();
        $pageLeadIds = $leads->getCollection()->modelKeys();
        $shareStatuses = EmployeeDataActivity::query()
            ->where('user_id', $user->id)
            ->whereIn('event_type', ['lead_share_requested', 'lead_shared'])
            ->whereIn('data_id', $pageLeadIds)
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->get(['data_id', 'event_type'])
            ->unique('data_id')
            ->mapWithKeys(fn (EmployeeDataActivity $activity): array => [(int) $activity->data_id => $activity->event_type]);

        return view('my-leads.index', [
            'leads' => $leads,
            'statusTotals' => $statusTotals,
            'totalLeads' => $statusTotals->sum(),
            'isTeamLeaderView' => $user->isTeamLeader(),
            'canShareLeads' => $canManageLeadSharing && $shareRecipients->isNotEmpty(),
            'canManageLeadSharing' => $canManageLeadSharing,
            'shareableTotal' => $shareableTotal,
            'shareStatuses' => $shareStatuses,
            'pendingRequests' => $pendingRequests,
            'shareRecipients' => $shareRecipients,
        ]);
    }

    public function share(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeWorkforce($user);
        abort_unless($user->canShareLeads(), 403, 'Your designation does not have permission to request lead sharing.');
        abort_if($user->isTeamLeader(), 403);
        abort_unless($user->teamMemberships()->where('is_active', true)
            ->whereHas('team', fn (Builder $team) => $team->where('is_active', true)->whereNotNull('leader_id'))->exists(), 403,
        );

        $validated = $request->validate([
            'data_id' => ['required', 'integer', 'exists:data,id'],
            'recipient_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $teamIds = $user->teamMemberships()->where('is_active', true)
            ->whereHas('team', fn (Builder $team) => $team->where('is_active', true))->pluck('team_id');
        $recipient = User::query()->whereKey($validated['recipient_user_id'])->where('is_active', true)
            ->whereHas('ledTeams', fn (Builder $team) => $team->where('is_active', true)->whereIn('id', $teamIds))
            ->firstOrFail();

        $trackedTypes = $this->trackedLeadTypes();
        $leadTypeChanges = EmployeeDataActivity::query()->where('user_id', $user->id)
            ->where('event_type', 'lead_type')->whereIn('data_type', $trackedTypes)->select('data_id')->distinct();
        $eligibleLeads = Data::query()->visibleTo($user);
        $eligibleLeads->whereKey($validated['data_id'])
            ->whereIn('id', $leadTypeChanges)
            ->whereIn('data_type', $trackedTypes);
        $leadIds = $eligibleLeads->pluck('id');

        $alreadyRequested = EmployeeDataActivity::query()->where('user_id', $user->id)
            ->whereIn('event_type', ['lead_share_requested', 'lead_shared'])->whereIn('data_id', $leadIds)
            ->pluck('data_id')->map(fn ($id): int => (int) $id)->all();
        $newRequests = 0;
        DB::transaction(function () use ($leadIds, $alreadyRequested, $user, $recipient, &$newRequests): void {
            foreach ($leadIds as $leadId) {
                if (in_array((int) $leadId, $alreadyRequested, true)) {
                    continue;
                }

                EmployeeDataActivity::query()->create([
                    'user_id' => $user->id,
                    'data_id' => $leadId,
                    'event_type' => 'lead_share_requested',
                    'recipient_user_id' => $recipient->id,
                    'occurred_at' => now(),
                ]);
                $newRequests++;
            }
        });

        return back()->with($newRequests ? 'success' : 'info', $leadIds->count()
            ? ($newRequests ? 'Lead sent to '.$recipient->name.' for approval.' : 'This lead already has a share request.')
            : 'This lead is no longer eligible to send for approval.');
    }

    public function approve(Request $request, EmployeeDataActivity $activity): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeWorkforce($user);
        abort_unless($user->isTeamLeader(), 403);
        abort_unless($user->canShareLeads(), 403, 'Your designation does not have permission to approve lead sharing.');
        abort_unless($activity->event_type === 'lead_share_requested' && (int) $activity->recipient_user_id === (int) $user->id, 404);

        $data = Data::query()->whereKey($activity->data_id)->visibleTo($user)->firstOrFail();
        abort_unless(in_array($data->data_type, $this->trackedLeadTypes(), true), 422, 'This lead no longer has a shareable lead type.');

        DB::transaction(function () use ($activity, $user): void {
            $lockedRequest = EmployeeDataActivity::query()->whereKey($activity->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRequest->event_type === 'lead_share_requested'
                && (int) $lockedRequest->recipient_user_id === (int) $user->id, 404);
            $lockedRequest->update([
                'event_type' => 'lead_shared',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('success', 'Lead approved and added to your shared team leads.');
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

    private function trackedLeadTypes(): array
    {
        return array_values(array_diff(array_keys(Data::DATA_TYPE_COLORS), ['No Leads', 'Unreliable Data']));
    }

    private function authorizeWorkforce(User $user): void
    {
        $designation = strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        abort_if($user->isSuperAdmin() || in_array($user->role, ['admin', 'head'], true)
            || str_contains($designation, 'admin') || str_contains($designation, 'head'), 404);
    }
}
