<?php

namespace App\Services;

use App\Models\Data;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DataDistributionService
{
    public function dataQuery(User $user, array $scope): Builder
    {
        $query = Data::query();

        if (! $user->isSuperAdmin()) {
            $query->where('owner_id', $user->getKey());
        }

        if ($scope['month'] === 'unassigned') {
            $query->whereNull('data_month');
        } else {
            $monthStart = Carbon::createFromFormat('!Y-m', $scope['month']);
            $query
                ->where('data_month', '>=', $monthStart->format('Y-m-d'))
                ->where('data_month', '<', $monthStart->copy()->addMonth()->format('Y-m-d'));
        }

        if ($scope['industry'] !== null) {
            $scope['industry'] === 'unassigned'
                ? $query->whereNull('industry_id')
                : $query->where('industry_id', $scope['industry']);
        }

        if ($scope['city'] !== null) {
            $scope['city'] === 'unassigned'
                ? $query->whereNull('city_id')
                : $query->where('city_id', $scope['city']);
        }

        if ($scope['status'] !== '') {
            $query->where('data_type', $scope['status']);
        }

        if ($scope['search'] !== '') {
            $query->where(function (Builder $query) use ($scope): void {
                $search = '%'.$scope['search'].'%';
                $query
                    ->where('business_name', 'like', $search)
                    ->orWhere('contact_name', 'like', $search)
                    ->orWhere('phone_number', 'like', $search)
                    ->orWhere('business_number', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        return $query;
    }

    public function availableTeams(User $user): Collection
    {
        $query = Team::query()
            ->where('is_active', true)
            ->whereHas('leader', fn (Builder $leaderQuery) => $leaderQuery->where('is_active', true))
            ->with('leader:id,name');

        if ($user->isTeamLeader()) {
            $query->where('leader_id', $user->getKey());
        }

        return $query->orderBy('name')->get(['id', 'name', 'leader_id']);
    }

    public function availableEmployees(User $user): Collection
    {
        return $this->activeEmployeesQuery($user)
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id']);
    }

    public function distribute(User $user, array $scope, array $distribution, bool $includeRecordDetails = false): array
    {
        return DB::transaction(fn (): array => $this->buildAllocation(
            $user,
            $scope,
            $distribution,
            true,
            $includeRecordDetails,
        ));
    }

    public function preview(User $user, array $scope, array $distribution): array
    {
        return DB::transaction(fn (): array => $this->buildAllocation(
            $user,
            $scope,
            $distribution,
            false,
            true,
        ));
    }

    private function buildAllocation(
        User $user,
        array $scope,
        array $distribution,
        bool $persist,
        bool $includeRecordDetails,
    ): array {
        $recipientIds = $this->recipientIds($user, $distribution, $persist);
        $recipientNames = User::query()
            ->whereIn('id', $recipientIds)
            ->pluck('name', 'id');
        $allocations = [];

        foreach ($recipientIds as $recipientId) {
            $allocations[$recipientId] = [
                'recipient_id' => $recipientId,
                'recipient_name' => $recipientNames[$recipientId],
                'count' => 0,
                'data' => [],
            ];
        }

        $recipientIndex = 0;
        $allocatedCount = 0;
        $recordColumns = $includeRecordDetails ? ['id', 'business_name'] : ['id'];
        $allocatedTeamId = $distribution['target_type'] === 'team'
            ? (int) $distribution['team_id']
            : null;
        $visibilityFrom = $distribution['visibility_from'];
        $visibilityUntil = $distribution['visibility_until'];

        if ($distribution['allocation_mode'] === 'count') {
            $requestedCount = (int) $distribution['count'];
            $query = $this->dataQuery($user, $scope)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($requestedCount);

            if ($persist) {
                $query->lockForUpdate();
            }

            $records = $query->get($recordColumns);
            if ($records->count() !== $requestedCount) {
                throw ValidationException::withMessages([
                    'count' => 'The selected number exceeds the matching data records.',
                ]);
            }

            foreach ($records->chunk(500) as $recordChunk) {
                $allocatedCount += $this->assignRecords(
                    $recordChunk,
                    $recipientIds,
                    $recipientIndex,
                    $allocations,
                    $includeRecordDetails,
                    $persist,
                    $allocatedTeamId,
                    $visibilityFrom,
                    $visibilityUntil,
                );
            }
        } else {
            $query = $this->dataQuery($user, $scope)
                ->select($recordColumns)
                ->orderBy('id');

            if ($persist) {
                $query->lockForUpdate();
            }

            $query->chunkById(500, function (Collection $records) use (
                $recipientIds,
                &$recipientIndex,
                &$allocatedCount,
                &$allocations,
                $includeRecordDetails,
                $persist,
                $allocatedTeamId,
                $visibilityFrom,
                $visibilityUntil,
            ): void {
                $allocatedCount += $this->assignRecords(
                    $records,
                    $recipientIds,
                    $recipientIndex,
                    $allocations,
                    $includeRecordDetails,
                    $persist,
                    $allocatedTeamId,
                    $visibilityFrom,
                    $visibilityUntil,
                );
            });
        }

        if ($allocatedCount === 0) {
            throw ValidationException::withMessages([
                'scope' => 'There are no matching data records to distribute.',
            ]);
        }

        return [
            'count' => $allocatedCount,
            'visibility_from' => $visibilityFrom,
            'visibility_until' => $visibilityUntil,
            'allocations' => array_values($allocations),
        ];
    }

    private function recipientIds(User $user, array $distribution, bool $lock = false): array
    {
        if ($distribution['target_type'] === 'team') {
            if ($user->isTeamLeader()) {
                throw ValidationException::withMessages([
                    'target_type' => 'Team leaders can distribute data only to employees in teams they lead.',
                ]);
            }

            $teamQuery = Team::query()->where('is_active', true);
            if ($lock) {
                $teamQuery->lockForUpdate();
            }
            $team = $teamQuery->find($distribution['team_id']);

            if ($team === null) {
                throw ValidationException::withMessages([
                    'team_id' => 'Choose an active team.',
                ]);
            }

            $leaderQuery = User::query()
                ->whereKey($team->leader_id)
                ->where('is_active', true);
            if ($lock) {
                $leaderQuery->lockForUpdate();
            }
            $leaderId = $leaderQuery->value('id');

            if ($leaderId === null) {
                throw ValidationException::withMessages([
                    'team_id' => 'The selected team must have an active team leader.',
                ]);
            }

            return [(int) $leaderId];
        }

        $requestedIds = array_map('intval', $distribution['employee_ids']);
        $employeesQuery = $this->activeEmployeesQuery($user)->whereIn('id', $requestedIds);
        if ($lock) {
            $employeesQuery->lockForUpdate();
        }
        $activeIds = $employeesQuery->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($activeIds) !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'employee_ids' => $user->isTeamLeader()
                    ? 'Choose only active employees from a team you lead.'
                    : 'Choose only active employees.',
            ]);
        }

        return $requestedIds;
    }

    private function activeEmployeesQuery(User $user): Builder
    {
        $query = User::query()
            ->where('role', User::ROLE_EMPLOYEE)
            ->where('is_active', true);

        if ($user->isTeamLeader()) {
            $query->whereHas('teamMemberships', fn (Builder $membershipQuery) => $membershipQuery
                ->where('is_active', true)
                ->whereHas('team', fn (Builder $teamQuery) => $teamQuery
                    ->where('is_active', true)
                    ->where('leader_id', $user->getKey())));
        }

        return $query;
    }

    private function assignRecords(
        iterable $records,
        array $recipientIds,
        int &$recipientIndex,
        array &$allocations,
        bool $includeRecordDetails,
        bool $persist,
        ?int $allocatedTeamId,
        string $visibilityFrom,
        string $visibilityUntil,
    ): int {
        $assignments = [];
        $recordCount = 0;

        foreach ($records as $record) {
            $recipientId = $recipientIds[$recipientIndex % count($recipientIds)];
            $assignments[$recipientId][] = $record->id;
            $allocations[$recipientId]['count']++;
            if ($includeRecordDetails) {
                $allocations[$recipientId]['data'][] = [
                    'id' => (int) $record->id,
                    'business_name' => $record->business_name,
                ];
            }
            $recipientIndex++;
            $recordCount++;
        }

        if ($persist) {
            foreach ($assignments as $recipientId => $ids) {
                Data::query()
                    ->whereIn('id', $ids)
                    ->update([
                        'owner_id' => $recipientId,
                        'allocated_team_id' => $allocatedTeamId,
                        'visibility_from' => $visibilityFrom,
                        'visibility_until' => $visibilityUntil,
                        'updated_at' => now(),
                    ]);
            }
        }

        return $recordCount;
    }
}
