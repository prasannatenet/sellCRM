<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataNoteController extends Controller
{
    public function store(Request $request, Data $data): JsonResponse
    {
        $user = $request->user();
        $sharedByTeamMember = $user->isTeamLeader() && EmployeeDataActivity::query()
            ->where('data_id', $data->id)->where('event_type', 'lead_shared')
            ->where(fn ($shared) => $shared->where('recipient_user_id', $user->id)->orWhereNull('recipient_user_id'))
            ->whereHas('user', fn ($member) => $member->whereHas('teamMemberships', fn ($membership) => $membership
                ->where('is_active', true)->whereHas('team', fn ($team) => $team
                    ->where('is_active', true)->where('leader_id', $user->id))))
            ->exists();
        abort_unless(($user->isSuperAdmin() || (int) $data->owner_id === (int) $user->id
            || $sharedByTeamMember
            || ($data->allocatedTeam && ($data->allocatedTeam->leader_id === $user->id
                || $user->teamMemberships()->where('team_id', $data->allocated_team_id)->where('is_active', true)->exists())))
            && Data::query()->whereKey($data->getKey())->visibleTo($user)->exists(), 404);

        $validated = $request->validate(['note' => ['required', 'string', 'max:5000']]);
        $note = $data->callNotes()->create(['user_id' => $user->id, 'note' => $validated['note']]);
        if (! $user->isSuperAdmin()) {
            EmployeeDataActivity::query()->create(['user_id' => $user->id, 'data_id' => $data->id, 'event_type' => 'note', 'occurred_at' => now()]);
        }
        $note->load('author:id,name');

        return response()->json(['note' => [
            'text' => $note->note,
            'author' => $note->author->name,
            'created_at' => $note->created_at->format('M j, Y g:i A'),
        ]], 201);
    }
}
