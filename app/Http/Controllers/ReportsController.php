<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\DataCallLog;
use App\Models\DataCallNote;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $designationName = mb_strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        $canViewOrganizationReports = $user->isSuperAdmin()
            || in_array($user->role, ['admin', 'head'], true)
            || str_contains($designationName, 'admin')
            || str_contains($designationName, 'head');

        abort_unless($canViewOrganizationReports || $user->isTeamLeader() || $user->hasPermission('reports'), 403);

        $employeeQuery = User::query()
            ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, 'admin', 'head'])
            ->where(function (Builder $query): void {
                $query->whereNull('designation')
                    ->orWhere(function (Builder $query): void {
                        $query->whereRaw('LOWER(designation) NOT LIKE ?', ['%admin%'])
                            ->whereRaw('LOWER(designation) NOT LIKE ?', ['%head%']);
                    });
            })
            ->whereDoesntHave('designationRecord', fn (Builder $designation) => $designation
                ->whereRaw('LOWER(name) LIKE ?', ['%admin%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%head%']))
            ->with(['teams' => fn ($query) => $query
                ->where('teams.is_active', true)
                ->wherePivot('is_active', true)
                ->select('teams.id', 'teams.name')])
            ->orderBy('name');

        if (! $canViewOrganizationReports) {
            if ($user->isTeamLeader()) {
                $teamMemberIds = $user->ledTeamsWithActiveMembers()
                    ->with(['members' => fn ($query) => $query
                        ->where('is_active', true)
                        ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true))])
                    ->get()
                    ->flatMap(fn ($team) => $team->members->pluck('user_id'))
                    ->push($user->id)
                    ->unique()
                    ->values();

                $employeeQuery->whereIn('id', $teamMemberIds);
            } else {
                $employeeQuery->whereKey($user->id);
            }
        }

        $employees = $employeeQuery->get();

        $ids = $employees->modelKeys();
        $qualifiedTypes = collect(array_keys(Data::DATA_TYPE_COLORS))
            ->filter(fn (string $type): bool => str_starts_with(strtolower($type), 'qualified'))
            ->values()->all();

        $leadTotals = Data::query()->whereIn('owner_id', $ids)
            ->selectRaw('owner_id, COUNT(*) as assigned_count, SUM(CASE WHEN data_type IN ('.implode(',', array_fill(0, count($qualifiedTypes), '?')).') THEN 1 ELSE 0 END) as converted_count', $qualifiedTypes)
            ->groupBy('owner_id')->get()->keyBy('owner_id');
        $statusTotals = Data::query()->whereIn('owner_id', $ids)
            ->selectRaw('owner_id, COALESCE(NULLIF(data_type, \'\'), \'Unspecified\') as status_name, COUNT(*) as total')
            ->groupBy('owner_id', 'data_type')->get()->groupBy('owner_id');
        $calls = DataCallLog::query()->whereIn('user_id', $ids)->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $notes = DataCallNote::query()->whereIn('user_id', $ids)->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->pluck('total', 'user_id');

        $workedLeads = collect();
        if (Schema::hasTable('employee_data_activities')) {
            $workedLeads = EmployeeDataActivity::query()->whereIn('user_id', $ids)
                ->selectRaw('user_id, COUNT(DISTINCT data_id) as total')->groupBy('user_id')->pluck('total', 'user_id');
        } else {
            $workedLeads = DataCallLog::query()->whereIn('user_id', $ids)
                ->selectRaw('user_id, COUNT(DISTINCT data_id) as total')->groupBy('user_id')->pluck('total', 'user_id');
        }

        $employees->each(function (User $employee) use ($leadTotals, $statusTotals, $calls, $notes, $workedLeads): void {
            $totals = $leadTotals->get($employee->id);
            $employee->setAttribute('assigned_leads_count', (int) ($totals?->assigned_count ?? 0));
            $employee->setAttribute('converted_leads_count', (int) ($totals?->converted_count ?? 0));
            $employee->setAttribute('conversion_rate', $totals && (int) $totals->assigned_count > 0
                ? round(((int) $totals->converted_count / (int) $totals->assigned_count) * 100, 1) : 0);
            $employee->setAttribute('calls_count', (int) ($calls[$employee->id] ?? 0));
            $employee->setAttribute('notes_count', (int) ($notes[$employee->id] ?? 0));
            $employee->setAttribute('worked_leads_count', (int) ($workedLeads[$employee->id] ?? 0));
            $employee->setAttribute('lead_status_totals', $statusTotals->get($employee->id, collect()));
        });

        return view('reports.index', [
            'employees' => $employees,
            'reportScope' => $canViewOrganizationReports
                ? 'Organization-wide'
                : ($user->isTeamLeader() ? 'Your team' : 'Your activity'),
            'totals' => [
                'assigned' => $employees->sum('assigned_leads_count'),
                'converted' => $employees->sum('converted_leads_count'),
                'calls' => $employees->sum('calls_count'),
                'notes' => $employees->sum('notes_count'),
            ],
        ]);
    }
}
