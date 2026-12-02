<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadShareController extends Controller
{
    public function store(Request $request, Data $data): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('data') || $user->hasPermission('calls'), 403);
        abort_unless($user->canShareLeads(), 403, 'Your designation does not have permission to request lead sharing.');
        abort_unless(Data::query()->whereKey($data->getKey())->visibleTo($user)->exists(), 404);
        abort_unless($data->data_type === 'Qualified -Transfer Now', 422, 'Set the lead type to Qualified -Transfer Now before sharing it.');

        $validated = $request->validate([
            'recipient_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $teamIds = $user->teamMemberships()->where('is_active', true)
            ->whereHas('team', fn (Builder $team) => $team->where('is_active', true))
            ->select('team_id');
        $recipient = User::query()->whereKey($validated['recipient_user_id'])
            ->where('is_active', true)
            ->where(function (Builder $query) use ($teamIds): void {
                $query->whereHas('ledTeams', fn (Builder $team) => $team->where('is_active', true)->whereIn('id', $teamIds))
                    ->orWhereHas('teamMemberships', fn (Builder $membership) => $membership->where('is_active', true)
                        ->whereIn('team_id', $teamIds)->where('is_team_leader', true));
            })->firstOrFail();

        abort_if($recipient->is($user), 422, 'Choose another team leader to share this lead.');

        $existingShare = EmployeeDataActivity::query()->where('user_id', $user->id)
            ->where('data_id', $data->id)->where('event_type', 'lead_shared')
            ->where('recipient_user_id', $recipient->id)->exists();
        abort_if($existingShare, 422, 'This lead has already been shared with that recipient.');

        $eventType = $user->isTeamLeader() ? 'lead_shared' : 'lead_share_requested';

        EmployeeDataActivity::query()->firstOrCreate([
            'user_id' => $user->id,
            'data_id' => $data->id,
            'event_type' => $eventType,
            'recipient_user_id' => $recipient->id,
        ], ['occurred_at' => now()]);

        return response()->json(['message' => $user->isTeamLeader()
            ? 'Lead transferred to '.$recipient->name.'.'
            : 'Approval requested from '.$recipient->name.'.']);
    }
}
