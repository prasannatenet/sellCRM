<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use App\Models\City;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CallsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'industry' => ['nullable', 'integer', 'exists:industries,id'],
            'city' => ['nullable', 'integer', 'exists:cities,id'],
            'data_type' => ['nullable', 'string', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
            'owner' => ['nullable', 'integer', 'exists:users,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $user = $request->user();
        $canEditCalls = $user->hasPermission('data') || $user->hasPermission('calls');
        $designation = strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        $canViewCallDetails = $user->isSuperAdmin() || in_array($user->role, ['admin', 'head'], true)
            || $user->isTeamLeader() || str_contains($designation, 'admin') || str_contains($designation, 'head')
            || str_contains($designation, 'bdm');

        $applyAccessScope = function (Builder $query) use ($user): Builder {
            $query->visibleTo($user);
            if ($user->isSuperAdmin()) {
                return $query;
            }

            return $query->where(function (Builder $query) use ($user): void {
                $query->where('owner_id', $user->getKey());

                if ($user->isTeamLeader()) {
                    $teamIds = $user->ledTeams()->where('is_active', true)->select('id');
                    $memberIds = User::query()->whereHas('teamMemberships', fn (Builder $membership) => $membership
                        ->where('is_active', true)->whereIn('team_id', $teamIds)
                        ->whereHas('team', fn (Builder $team) => $team->where('is_active', true)))
                        ->select('id');
                    $sharedDataIds = EmployeeDataActivity::query()->where('event_type', 'lead_shared')
                        ->where(function (Builder $shared) use ($user, $memberIds): void {
                            $shared->where('recipient_user_id', $user->id)
                                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('recipient_user_id')->whereIn('user_id', $memberIds));
                        })->select('data_id');
                    $query->orWhereIn('id', $sharedDataIds);

                    return;
                }

                $query->orWhereHas('allocatedTeam', fn (Builder $team) => $team
                    ->where('is_active', true)
                    ->where(function (Builder $team) use ($user): void {
                        $team->where('leader_id', $user->getKey())
                            ->orWhereHas('members', fn (Builder $members) => $members
                                ->where('user_id', $user->getKey())
                                ->where('is_active', true));
                    }));
            });
        };
        $visibleData = $applyAccessScope(Data::query());
        $industries = Industry::query()
            ->whereIn('id', (clone $visibleData)->select('industry_id')->whereNotNull('industry_id')->distinct())
            ->orderBy('name')->get(['id', 'name']);
        $cities = City::query()
            ->whereIn('id', (clone $visibleData)->select('city_id')->whereNotNull('city_id')->distinct())
            ->with('state:id,name')->orderBy('name')->get(['id', 'name', 'state_id']);
        $owners = User::query()
            ->whereIn('id', (clone $visibleData)->select('owner_id')->whereNotNull('owner_id')->distinct())
            ->orderBy('name')->get(['id', 'name']);
        $canRequestLeadShare = $user->canShareLeads();
        $shareRecipients = collect();
        if ($canRequestLeadShare) {
            $shareRecipientsQuery = User::query()->where('is_active', true)->where('id', '<>', $user->id);
            if ($user->isTeamLeader()) {
                $leaderRank = $user->designationRecord?->sort_order;
                $shareRecipientsQuery->where('role', '<>', User::ROLE_SUPER_ADMIN)
                    ->whereHas('designationRecord', fn (Builder $designation) => $leaderRank !== null
                        ? $designation->where('sort_order', '<=', $leaderRank)
                        : $designation->whereKey($user->designation_id));
            } else {
                $teamIds = $user->teamMemberships()->where('is_active', true)->select('team_id');
                $shareRecipientsQuery->whereHas('ledTeams', fn (Builder $team) => $team->where('is_active', true)->whereIn('id', $teamIds));
            }
            $shareRecipients = $shareRecipientsQuery->with('designationRecord:id,name')->orderBy('name')->get(['id', 'name', 'designation_id']);
        }

        $records = $applyAccessScope(Data::query())
            ->with(['industry:id,name', 'city:id,name,state_id', 'city.state:id,name', 'owner:id,name', 'callNotes.author:id,name'])
            ->when($canViewCallDetails, fn (Builder $query) => $query->with('callLogs.user:id,name'))
            ->when(filled($validated['industry'] ?? null), fn (Builder $query) => $query->where('industry_id', $validated['industry']))
            ->when(filled($validated['city'] ?? null), fn (Builder $query) => $query->where('city_id', $validated['city']))
            ->when(filled($validated['data_type'] ?? null), fn (Builder $query) => $query->where('data_type', $validated['data_type']))
            ->when(filled($validated['owner'] ?? null), fn (Builder $query) => $query->where('owner_id', $validated['owner']))
            ->when(filled($validated['month'] ?? null), fn (Builder $query) => $query->whereBetween('data_month', [
                $validated['month'].'-01',
                now()->parse($validated['month'].'-01')->endOfMonth()->toDateString(),
            ]))
            ->when(filled($validated['search'] ?? null), function (Builder $query) use ($validated): void {
                $term = '%'.trim($validated['search']).'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('business_name', 'like', $term)
                        ->orWhere('contact_name', 'like', $term)
                        ->orWhere('phone_number', 'like', $term)
                        ->orWhere('business_number', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('website', 'like', $term)
                        ->orWhere('linkedin_url', 'like', $term)
                        ->orWhere('facebook', 'like', $term)
                        ->orWhere('instagram', 'like', $term)
                        ->orWhere('data_type', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhere('meeting_start', 'like', $term)
                        ->orWhere('meeting_end', 'like', $term)
                        ->orWhere('calling_date', 'like', $term)
                        ->orWhere('meeting_date', 'like', $term)
                        ->orWhere('meeting_start_date', 'like', $term)
                        ->orWhere('meeting_due_date', 'like', $term)
                        ->orWhereHas('callNotes', fn (Builder $note) => $note->where('note', 'like', $term))
                        ->orWhereHas('industry', fn (Builder $industry) => $industry->where('name', 'like', $term))
                        ->orWhereHas('city', fn (Builder $city) => $city->where('name', 'like', $term)->orWhereHas('state', fn (Builder $state) => $state->where('name', 'like', $term)))
                        ->orWhereHas('owner', fn (Builder $owner) => $owner->where('name', 'like', $term));
                });
            })
            ->orderBy('industry_id')
            ->orderBy('city_id')
            ->orderByRaw('CASE WHEN phone_number IS NULL OR phone_number = ? THEN 1 ELSE 0 END', [''])
            ->orderBy('business_name')
            ->paginate(25)
            ->withQueryString();

        $recordGroups = $records->getCollection()
            ->groupBy(fn (Data $record): string => ($record->industry_id ?? 'unassigned').'|'.($record->city_id ?? 'unassigned'))
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'industry' => $first->industry?->name ?? 'Unassigned industry',
                    'city' => $first->city
                        ? $first->city->name.($first->city->state ? ', '.$first->city->state->name : '')
                        : 'Unassigned city',
                    'records' => $group,
                ];
            })
            ->values();

        return view('calls.index', [
            'records' => $records,
            'recordGroups' => $recordGroups,
            'search' => trim($validated['search'] ?? ''),
            'industries' => $industries,
            'cities' => $cities,
            'owners' => $owners,
            'shareRecipients' => $shareRecipients,
            'canRequestLeadShare' => $canRequestLeadShare,
            'canEditCalls' => $canEditCalls,
            'filters' => $validated,
            'canViewCallDetails' => $canViewCallDetails,
        ]);
    }
}
