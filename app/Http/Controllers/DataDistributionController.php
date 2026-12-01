<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Data;
use App\Models\Industry;
use App\Models\User;
use App\Services\DataDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DataDistributionController extends Controller
{
    public function create(Request $request, DataDistributionService $distribution): View
    {
        $scope = $this->validatedScope($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $viewData = $this->distributionViewData($distribution, $user, $scope);
        $viewData['returnToAllocations'] = $request->query('return_to') === 'allocations';

        if ($request->ajax()) {
            return view('data.partials.distribution-modal', $viewData);
        }

        return view('data.distribution', $viewData);
    }

    public function preview(Request $request, DataDistributionService $distribution): JsonResponse|View
    {
        $scope = $this->validatedScope($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $validated = $this->validatedDistribution($request, $distribution, $user, $scope);
        $preview = $distribution->preview($user, $scope, $validated);
        $message = "{$preview['count']} data ".($preview['count'] === 1 ? 'record is' : 'records are').' ready to distribute.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'count' => $preview['count'],
                'allocations' => $preview['allocations'],
            ]);
        }

        return view('data.distribution', [
            ...$this->distributionViewData($distribution, $user, $scope),
            'allocationPreview' => $preview,
            'distributionInput' => $validated,
            'returnToAllocations' => $request->input('return_to') === 'allocations',
        ]);
    }

    public function store(Request $request, DataDistributionService $distribution): RedirectResponse|JsonResponse
    {
        $scope = $this->validatedScope($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $validated = $this->validatedDistribution($request, $distribution, $user, $scope);

        $result = $distribution->distribute($user, $scope, $validated, $request->expectsJson());
        $message = "{$result['count']} data ".($result['count'] === 1 ? 'record was' : 'records were').' distributed.';

        if (! $request->expectsJson() && $request->input('return_to') === 'allocations') {
            return redirect()->route('data.distribution.allocations', array_filter([
                'month' => $scope['month'] === 'unassigned' ? null : $scope['month'],
                'search' => $scope['search'] !== '' ? $scope['search'] : null,
            ], fn ($value) => $value !== null))->with('success', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'count' => $result['count'],
                'allocations' => $result['allocations'],
            ]);
        }

        $redirectParameters = array_filter([
            'month' => $scope['month'],
            'industry' => $scope['industry'],
            'city' => $scope['city'],
            'status' => $scope['status'] !== '' ? $scope['status'] : null,
            'search' => $scope['search'] !== '' ? $scope['search'] : null,
        ], fn ($value) => $value !== null);

        return redirect()
            ->route('data.index', $redirectParameters)
            ->with('success', $message);
    }

    private function validatedDistribution(
        Request $request,
        DataDistributionService $distribution,
        User $user,
        array $scope,
    ): array {
        $validated = $request->validate([
            'target_type' => [
                'required',
                Rule::in($user->isTeamLeader() ? ['employees'] : ['team', 'employees']),
            ],
            'team_id' => [
                'nullable',
                'required_if:target_type,team',
                'integer',
                Rule::exists('teams', 'id')->where('is_active', true),
            ],
            'employee_ids' => ['nullable', 'required_if:target_type,employees', 'array', 'min:1'],
            'employee_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_EMPLOYEE)
                    ->where('is_active', true),
            ],
            'allocation_mode' => ['required', Rule::in(['all', 'count'])],
            'count' => ['exclude_unless:allocation_mode,count', 'required', 'integer', 'min:1'],
        ]);

        if ($user->isSuperAdmin()) {
            $visibilityDates = $request->validate([
                'visibility_from' => ['nullable', 'date_format:Y-m-d', 'required_with:visibility_until'],
                'visibility_until' => ['nullable', 'date_format:Y-m-d', 'required_with:visibility_from', 'after_or_equal:visibility_from'],
            ]);

            $validated['visibility_from'] = $visibilityDates['visibility_from'] ?? today()->toDateString();
            $validated['visibility_until'] = $visibilityDates['visibility_until'] ?? today()->addDays(29)->toDateString();
        } else {
            $validated['visibility_from'] = today()->toDateString();
            $validated['visibility_until'] = today()->addDays(29)->toDateString();
        }

        if ($validated['allocation_mode'] === 'count' && $scope['city'] === null) {
            throw ValidationException::withMessages([
                'allocation_mode' => 'A specific number can only be distributed from a city folder.',
            ]);
        }

        $scopeCount = $distribution->dataQuery($user, $scope)->count();
        if ($validated['allocation_mode'] === 'count' && (int) $validated['count'] > $scopeCount) {
            throw ValidationException::withMessages([
                'count' => "Choose a number no greater than the {$scopeCount} matching data records.",
            ]);
        }

        return $validated;
    }

    private function distributionViewData(DataDistributionService $distribution, User $user, array $scope): array
    {
        return [
            'scope' => $scope,
            'scopeLabel' => $this->scopeLabel($scope),
            'scopeCount' => $distribution->dataQuery($user, $scope)->count(),
            'teams' => $distribution->availableTeams($user),
            'employees' => $distribution->availableEmployees($user),
            'isTeamLeader' => $user->isTeamLeader(),
            'isSuperAdmin' => $user->isSuperAdmin(),
        ];
    }

    private function validatedScope(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['required', 'regex:/^(?:\d{4}-(?:0[1-9]|1[0-2])|unassigned)$/'],
            'industry' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'city' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
            'status' => ['nullable', 'string', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $industry = $validated['industry'] ?? null;
        $city = $validated['city'] ?? null;

        abort_if($industry === null && $city !== null, 404);

        return [
            'month' => $validated['month'],
            'industry' => $industry,
            'city' => $city,
            'status' => $validated['status'] ?? '',
            'search' => trim($validated['search'] ?? ''),
        ];
    }

    private function scopeLabel(array $scope): string
    {
        $labels = [
            $scope['month'] === 'unassigned'
                ? 'No month assigned'
                : Carbon::createFromFormat('!Y-m', $scope['month'])->format('F Y'),
        ];

        if ($scope['industry'] !== null) {
            $labels[] = $scope['industry'] === 'unassigned'
                ? 'Unassigned industry'
                : Industry::query()->findOrFail($scope['industry'])->name;
        }

        if ($scope['city'] !== null) {
            if ($scope['city'] === 'unassigned') {
                $labels[] = 'Unassigned city';
            } else {
                $city = City::query()->with('state')->findOrFail($scope['city']);
                $labels[] = $city->state === null ? $city->name : "{$city->name}, {$city->state->name}";
            }
        }

        if ($scope['status'] !== '') {
            $labels[] = "Status: {$scope['status']}";
        }

        if ($scope['search'] !== '') {
            $labels[] = "Search: {$scope['search']}";
        }

        return implode(' / ', $labels);
    }
}
