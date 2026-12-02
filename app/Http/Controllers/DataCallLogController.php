<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\DataCallLog;
use App\Models\EmployeeDataActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataCallLogController extends Controller
{
    public function store(Request $request, Data $data): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('data') || $user->hasPermission('calls'), 403);

        $sharedByTeamMember = $user->isTeamLeader() && EmployeeDataActivity::query()
            ->where('data_id', $data->id)->where('event_type', 'lead_shared')
            ->where(function ($shared) use ($user): void {
                $shared->where('recipient_user_id', $user->id)->orWhereNull('recipient_user_id');
            })
            ->whereHas('user', fn ($member) => $member->whereHas('teamMemberships', fn ($membership) => $membership
                ->where('is_active', true)->whereHas('team', fn ($team) => $team
                    ->where('is_active', true)->where('leader_id', $user->id))))
            ->exists();

        $canAccessRecord = $user->isSuperAdmin()
            || (int) $data->owner_id === (int) $user->getKey()
            || $sharedByTeamMember
            || ($data->allocated_team_id !== null && $data->allocatedTeam()
                ->where('is_active', true)
                ->where(function ($team) use ($user): void {
                    $team->where('leader_id', $user->getKey())
                        ->orWhereHas('members', fn ($members) => $members
                            ->where('user_id', $user->getKey())
                            ->where('is_active', true));
                })->exists());

        abort_unless($canAccessRecord && Data::query()->whereKey($data->getKey())->visibleTo($user)->exists(), 404);

        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:50'],
        ]);
        $requestedNumber = preg_replace('/\D+/', '', $validated['phone_number']) ?? '';
        $phoneNumber = collect([$data->phone_number, $data->business_number])
            ->filter(fn (?string $number): bool => $number !== null && (preg_replace('/\D+/', '', $number) ?? '') === $requestedNumber)
            ->first();

        abort_unless($requestedNumber !== '' && $phoneNumber !== null, 422);

        $callLog = $data->callLogs()->create([
            'user_id' => $user->getKey(),
            'phone_number' => $phoneNumber,
            'called_at' => now(),
        ]);
        if (! $user->isSuperAdmin()) {
            EmployeeDataActivity::query()->create(['user_id' => $user->id, 'data_id' => $data->id, 'event_type' => 'call', 'occurred_at' => now()]);
        }

        return response()->json([
            'message' => 'Call attempt logged.',
            'called_at' => $callLog->called_at->format('M j, Y g:i:s A'),
            'details_url' => route('data.call-logs.details', $callLog),
        ], 201);
    }

    public function updateDetails(Request $request, DataCallLog $callLog): JsonResponse
    {
        $user = $request->user();
        $designation = strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        abort_unless($user->isSuperAdmin() || in_array($user->role, ['admin', 'head'], true)
            || $user->isTeamLeader() || str_contains($designation, 'admin') || str_contains($designation, 'head')
            || str_contains($designation, 'bdm'), 403);
        abort_unless(Data::query()->whereKey($callLog->data_id)->visibleTo($user)->exists(), 404);

        $validated = $request->validate([
            'project_quotation' => ['nullable', 'string', 'max:5000'],
            'client_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);
        $callLog->update([
            'project_quotation' => filled($validated['project_quotation'] ?? null) ? trim($validated['project_quotation']) : null,
            'client_amount' => $validated['client_amount'] ?? null,
        ]);

        return response()->json([
            'message' => 'Call quotation and amount saved.',
            'project_quotation' => $callLog->project_quotation,
            'client_amount' => $callLog->client_amount,
        ]);
    }
}
