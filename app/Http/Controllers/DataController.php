<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Data;
use App\Models\Industry;
use App\Models\EmployeeDataActivity;
use App\Services\BusinessCodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'industry' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'city' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'status' => ['nullable', 'string', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $selectedIndustry = $validated['industry'] ?? null;
        $selectedCity = $validated['city'] ?? null;
        $selectedStatus = $validated['status'] ?? '';
        $searchQuery = trim($validated['search'] ?? '');
        abort_if($selectedIndustry === null && $selectedCity !== null, 404);

        $ownerScope = fn (Builder $query) => $query->visibleTo(auth()->user())->when(
            ! auth()->user()->isSuperAdmin(),
            fn (Builder $query) => $query->where(function (Builder $query): void {
                $user = auth()->user();
                $query->where('owner_id', $user->getKey())
                    ->orWhereHas('allocatedTeam', fn (Builder $team) => $team->where('is_active', true)->where(function (Builder $team) use ($user): void {
                        $team->where('leader_id', $user->getKey())->orWhereHas('members', fn (Builder $members) => $members
                            ->where('user_id', $user->getKey())->where('is_active', true));
                    }));
            }),
        );
        $industryFolders = Industry::query()
            ->select(['id', 'name'])
            ->whereHas('data', $ownerScope)
            ->withCount(['data' => $ownerScope])
            ->orderBy('name')
            ->get()
            ->map(fn (Industry $industry): array => [
                'industry' => (string) $industry->id,
                'label' => $industry->name,
                'count' => (int) $industry->data_count,
            ])
            ->values();

        $unassignedIndustryCount = $ownerScope(Data::query())
            ->whereNull('industry_id')
            ->count();

        $cityFolders = collect();
        $unassignedCityCount = 0;
        $dataRecords = null;
        $selectedCityLabel = null;
        $industryAnalysis = null;
        $selectedIndustryLabel = $selectedIndustry === 'unassigned'
            ? 'Unassigned industry'
            : ($selectedIndustry !== null ? Industry::query()->whereKey($selectedIndustry)->value('name') : null);

        if ($selectedIndustry !== null) {
            if ($selectedIndustry !== 'unassigned') {
                abort_unless($selectedIndustryLabel !== null, 404);
            }

            $industryDataScope = fn (Builder $query): Builder => $ownerScope($query)
                ->when(
                    $selectedIndustry === 'unassigned',
                    fn (Builder $query) => $query->whereNull('industry_id'),
                )
                ->when(
                    $selectedIndustry !== null && $selectedIndustry !== 'unassigned',
                    fn (Builder $query) => $query->where('industry_id', $selectedIndustry),
                );

            if ($selectedCity === null) {
                $industryData = $industryDataScope(Data::query());
                $industryAnalysis = [
                    'total' => (clone $industryData)->count(),
                    'cities' => (clone $industryData)->whereNotNull('city_id')->distinct()->count('city_id'),
                    'with_phone' => (clone $industryData)->where(function (Builder $query): void {
                        $query->whereNotNull('phone_number')->where('phone_number', '<>', '')
                            ->orWhere(fn (Builder $query) => $query->whereNotNull('business_number')->where('business_number', '<>', ''));
                    })->count(),
                    'with_email' => (clone $industryData)->whereNotNull('email')->where('email', '<>', '')->count(),
                    'with_website' => (clone $industryData)->whereNotNull('website')->where('website', '<>', '')->count(),
                    'with_meeting' => (clone $industryData)->where(function (Builder $query): void {
                        $query->whereNotNull('meeting_start_date')->orWhereNotNull('meeting_due_date')->orWhereNotNull('meeting_date');
                    })->count(),
                    'recent' => (clone $industryData)->where('created_at', '>=', now()->subDays(30))->count(),
                    'statuses' => (clone $industryData)
                        ->selectRaw("COALESCE(NULLIF(data_type, ''), 'Unspecified') as label, COUNT(*) as total")
                        ->groupBy('data_type')->orderByDesc('total')->get(),
                    'months' => (clone $industryData)->whereNotNull('data_month')
                        ->selectRaw('substr(data_month, 1, 7) as label, COUNT(*) as total')
                        ->groupBy('label')->orderByDesc('label')->limit(6)->get()->reverse()->values(),
                    'owners' => (clone $industryData)->select('owner_id')->selectRaw('COUNT(*) as total')
                        ->with('owner:id,name')->groupBy('owner_id')->orderByDesc('total')->limit(5)->get(),
                ];
                $industryAnalysis['unassigned_city'] = $industryDataScope(Data::query())->whereNull('city_id')->count();
            }

            $cityScope = $industryDataScope;

            $cityFolders = City::query()
                    ->select(['id', 'state_id', 'name'])
                    ->whereHas('data', $cityScope)
                    ->withCount(['data as matching_data_count' => $cityScope])
                    ->with('state:id,name')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (City $city): array => [
                        'city' => (string) $city->id,
                        'label' => "{$city->name}, {$city->state->name}",
                        'count' => (int) $city->matching_data_count,
                    ])
                    ->values();

            $unassignedCityCount = $cityScope(Data::query())
                    ->whereNull('city_id')
                    ->count();

            if ($selectedCity !== null) {
                    if ($selectedCity === 'unassigned') {
                        $selectedCityLabel = 'Unassigned city';
                    } else {
                        $selectedCityFolder = $cityFolders->firstWhere('city', $selectedCity);
                        abort_if($selectedCityFolder === null, 404);
                        $selectedCityLabel = $selectedCityFolder['label'];
                    }

                    $dataRecords = $cityScope(Data::query())
                        ->with(['industry', 'owner'])
                        ->with('city')
                        ->when(
                            $selectedStatus !== '',
                            fn (Builder $query) => $query->where('data_type', $selectedStatus),
                        )
                        ->when(
                            $searchQuery !== '',
                            fn (Builder $query) => $query->where(function (Builder $query) use ($searchQuery): void {
                                $search = '%'.$searchQuery.'%';
                                $query
                                    ->where('business_name', 'like', $search)
                                    ->orWhere('contact_name', 'like', $search)
                                    ->orWhere('phone_number', 'like', $search)
                                    ->orWhere('business_number', 'like', $search)
                                    ->orWhere('email', 'like', $search);
                            }),
                        )
                        ->when(
                            $selectedCity === 'unassigned',
                            fn (Builder $query) => $query->whereNull('city_id'),
                        )
                        ->when(
                            $selectedCity !== 'unassigned',
                            fn (Builder $query) => $query->where('city_id', $selectedCity),
                        )
                        ->latest()
                        ->paginate(25)
                        ->withQueryString();
            }
        }

        return view('data.index', [
            'dataRecords' => $dataRecords,
            'selectedIndustry' => $selectedIndustry,
            'selectedCity' => $selectedCity,
            'selectedCityLabel' => $selectedCityLabel,
            'selectedStatus' => $selectedStatus,
            'searchQuery' => $searchQuery,
            'selectedIndustryLabel' => $selectedIndustryLabel,
            'industryAnalysis' => $industryAnalysis,
            'industryFolders' => $industryFolders,
            'unassignedIndustryCount' => $unassignedIndustryCount,
            'cityFolders' => $cityFolders,
            'unassignedCityCount' => $unassignedCityCount,
            'canDistribute' => auth()->user()->hasPermission('distribution'),
        ]);
    }

    public function show(Data $data): View
    {
        abort_unless(
            (auth()->user()->isSuperAdmin() || (int) $data->owner_id === (int) auth()->id() || $this->canViewTeamData($data))
                && Data::query()->whereKey($data->getKey())->visibleTo(auth()->user())->exists(),
            404,
        );

        $user = auth()->user();
        $designationName = strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        $canViewCallHistory = $user->isSuperAdmin()
            || in_array($user->role, ['admin', 'head'], true)
            || $user->isTeamLeader()
            || str_contains($designationName, 'admin')
            || str_contains($designationName, 'head')
            || str_contains($designationName, 'bdm');
        $canViewLeadTimeline = $user->isSuperAdmin()
            || in_array($user->role, ['admin', 'head'], true)
            || str_contains($designationName, 'admin')
            || str_contains($designationName, 'head');

        $data->load(['industry', 'owner', 'callNotes.author']);
        if ($canViewCallHistory) {
            $data->load('callLogs.user:id,name');
        }
        $leadTimeline = $canViewLeadTimeline
            ? EmployeeDataActivity::query()->with(['user:id,name', 'source:id,name', 'recipient:id,name'])
                ->where('data_id', $data->id)->orderBy('occurred_at')->orderBy('id')->get()
            : collect();

        return view('data.show', [
            'dataRecord' => $data,
            'canViewCallHistory' => $canViewCallHistory,
            'canViewLeadTimeline' => $canViewLeadTimeline,
            'leadTimeline' => $leadTimeline,
        ]);
    }

    public function updateDataType(Request $request, Data $data): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasPermission('data') || $request->user()->hasPermission('calls'), 403);
        abort_unless(
            (auth()->user()->isSuperAdmin() || (int) $data->owner_id === (int) auth()->id() || $this->canViewTeamData($data))
                && Data::query()->whereKey($data->getKey())->visibleTo(auth()->user())->exists(),
            404,
        );

        $validated = $request->validate([
            'data_type' => ['required', 'string', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
        ]);

        $data->update($validated);
        if (! auth()->user()->isSuperAdmin()) {
            EmployeeDataActivity::query()->create([
                'user_id' => auth()->id(), 'data_id' => $data->id, 'event_type' => 'lead_type',
                'data_type' => $data->data_type, 'occurred_at' => now(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data type updated.',
                'data_type' => $data->data_type,
            ]);
        }

        return back()->with('success', 'Data type updated.');
    }

    public function edit(Data $data): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('data.edit', [
            'dataRecord' => $data->load(['industry', 'owner']),
            'industries' => Industry::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Data $data): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'data_month' => ['nullable', 'date_format:Y-m'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'business_number' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'string', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'data_type' => ['nullable', 'string', 'max:255'],
            'calling_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_start_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_due_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_start' => ['nullable', 'date_format:H:i'],
            'meeting_end' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string'],
        ]);

        $businessName = trim((string) ($validated['business_name'] ?? $data->business_name));
        $industryId = array_key_exists('industry_id', $validated) ? $validated['industry_id'] : $data->industry_id;
        $cityId = $data->city_id;
        if ($businessName !== '' && Data::query()->where('id', '<>', $data->getKey())
            ->where('industry_id', $industryId)
            ->where('city_id', $cityId)
            ->where('business_name_normalized', app(BusinessCodeService::class)->normalizedBusinessName($businessName))
            ->exists()) {
            return back()->withErrors(['business_name' => 'This business name already exists in this industry and city.'])->withInput();
        }

        $phoneNumber = trim((string) ($validated['phone_number'] ?? ''));
        $businessNumber = trim((string) ($validated['business_number'] ?? ''));
        $normalizedPhone = preg_replace('/\D+/', '', $phoneNumber) ?: null;
        $normalizedBusinessNumber = preg_replace('/\D+/', '', $businessNumber) ?: null;
        $numbers = array_values(array_filter([$normalizedPhone, $normalizedBusinessNumber]));

        if ($numbers !== [] && Data::query()
            ->where('id', '<>', $data->getKey())
            ->where(fn (Builder $query) => $query
                ->whereIn('phone_number_normalized', $numbers)
                ->orWhereIn('business_number_normalized', $numbers))
            ->exists()) {
            return back()
                ->withErrors(['phone_number' => 'One of these numbers is already assigned to another data record.'])
                ->withInput();
        }

        $validated['data_month'] = filled($validated['data_month'] ?? null)
            ? $validated['data_month'].'-01'
            : null;
        $validated['business_name'] = (string) ($validated['business_name'] ?? '');
        $validated['phone_number'] = $phoneNumber !== '' ? $phoneNumber : null;
        $validated['phone_number_normalized'] = $normalizedPhone;
        $validated['business_number'] = $businessNumber !== '' ? $businessNumber : null;
        $validated['business_number_normalized'] = $normalizedBusinessNumber;

        $data->update($validated);

        return redirect()->route('data.show', $data)
            ->with('success', 'Data record details updated.');
    }

    private function canViewTeamData(Data $data): bool
    {
        $user = auth()->user();
        $sharedThroughAllocatedTeam = $data->allocated_team_id !== null && $user->teams()->whereKey($data->allocated_team_id)
            ->where('teams.is_active', true)->wherePivot('is_active', true)->exists()
            || $data->allocatedTeam()->where('leader_id', $user->getKey())->where('is_active', true)->exists();

        $ownedByLedTeamMember = $user->isTeamLeader() && $data->owner_id !== null
            && \App\Models\User::query()->whereKey($data->owner_id)
                ->whereHas('teamMemberships', fn (Builder $membership) => $membership
                    ->where('is_active', true)
                    ->whereHas('team', fn (Builder $team) => $team
                        ->where('is_active', true)
                        ->where('leader_id', $user->getKey())))
                ->exists();

        return $sharedThroughAllocatedTeam || $ownedByLedTeamMember;
    }
}
