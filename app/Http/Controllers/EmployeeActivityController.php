<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeActivitySession;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeActivityController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManager($request->user());

        return view('employee-activity.index', ['snapshotUrl' => route('live-activity.snapshot')]);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $viewer = $request->user();
        $this->authorizeManager($viewer);
        $users = $this->visibleEmployees($viewer)->with(['teamMemberships.team:id,name', 'ledTeams:id,name'])->orderBy('name')->get();
        $todaySessions = EmployeeActivitySession::query()
            ->whereDate('work_started_at', today())
            ->orderByDesc('work_started_at')
            ->get()->groupBy('user_id');
        $todayCalls = \App\Models\DataCallLog::query()->whereDate('called_at', today())
            ->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $todayLeads = EmployeeDataActivity::query()->whereDate('occurred_at', today())
            ->selectRaw('user_id, COUNT(DISTINCT data_id) as total')->groupBy('user_id')->pluck('total', 'user_id');

        return response()->json(['employees' => $users->map(fn (User $user): array => $this->employeeRow(
            $user,
            $todaySessions->get($user->id, collect())->first(),
            (int) ($todayCalls[$user->id] ?? 0),
            (int) ($todayLeads[$user->id] ?? 0),
        ))]);
    }

    public function employee(Request $request, User $employee): View
    {
        $this->authorizeManager($request->user());
        abort_unless($employee->isEmployee() && $this->visibleEmployees($request->user())->whereKey($employee->id)->exists(), 404);

        $sessions = $employee->activitySessions()->latest('work_started_at')->paginate(20);
        $activities = EmployeeDataActivity::query()->with('data:id,business_name,business_code')
            ->where('user_id', $employee->id)->latest('occurred_at')->paginate(30, ['*'], 'activities_page');
        $teams = $employee->teamMemberships()->where('is_active', true)->whereHas('team', fn (Builder $q) => $q->where('is_active', true))
            ->with('team:id,name')->get()->pluck('team.name')->filter()->unique()->values();

        return view('employee-activity.employee', compact('employee', 'sessions', 'activities', 'teams'));
    }

    public function mine(Request $request): View
    {
        abort_if($request->user()->isSuperAdmin(), 404);
        $user = $request->user();
        $session = $user->activitySessions()->whereDate('work_started_at', today())->latest('work_started_at')->first();
        $sessions = $user->activitySessions()->latest('work_started_at')->paginate(20);
        $activities = EmployeeDataActivity::query()->with('data:id,business_name,business_code')->where('user_id', $user->id)
            ->latest('occurred_at')->paginate(20, ['*'], 'activities_page');

        return view('employee-activity.mine', compact('session', 'sessions', 'activities'));
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isSuperAdmin(), 404);
        $validated = $request->validate([
            'is_visible' => ['required', 'boolean'],
            'engagement_state' => ['required', 'in:active,idle'],
            'activity' => ['sometimes', 'boolean'],
            'tab_switch_increment' => ['sometimes', 'integer', 'between:0,1'],
        ]);
        $session = $user->activitySessions()->whereDate('work_started_at', today())->latest('work_started_at')->first();
        if (! $session) {
            $session = $user->activitySessions()->create([
                'work_started_at' => now(), 'last_heartbeat_at' => now(), 'last_activity_at' => now(),
                'work_state' => 'working', 'engagement_state' => 'active', 'is_visible' => true,
            ]);
        }
        if ($session->ended_at) {
            return response()->json(['ended' => true, 'message' => 'Work session has ended.']);
        }

        $now = now();
        $last = $session->last_heartbeat_at;
        if ($last && $last->isSameDay($now)) {
            $seconds = min(60, max(0, $last->diffInSeconds($now)));
            $bucket = $session->work_state === 'on_break' ? 'break_seconds'
                : (! $session->is_visible ? 'hidden_seconds'
                    : ($session->engagement_state === 'idle' ? 'idle_seconds' : 'active_seconds'));
            $session->{$bucket} += $seconds;
        }
        $session->is_visible = $validated['is_visible'];
        $session->engagement_state = $validated['engagement_state'];
        if (($validated['activity'] ?? false) && $session->is_visible && $session->work_state === 'working') {
            $session->last_activity_at = $now;
        }
        $session->tab_switch_count += (int) ($validated['tab_switch_increment'] ?? 0);
        $session->last_heartbeat_at = $now;
        $session->save();

        return response()->json(['ended' => false]);
    }

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isSuperAdmin(), 404);
        $validated = $request->validate(['action' => ['required', 'in:start,break,resume,end']]);
        $session = $user->activitySessions()->whereDate('work_started_at', today())->latest('work_started_at')->first();
        $action = $validated['action'];

        if ($action === 'start') {
            if (! $session || $session->ended_at) {
                $session = $user->activitySessions()->create([
                    'work_started_at' => now(), 'last_heartbeat_at' => now(), 'last_activity_at' => now(),
                    'work_state' => 'working', 'engagement_state' => 'active', 'is_visible' => true,
                ]);
            }
        } else {
            abort_if(! $session || $session->ended_at, 422, 'Start a work session first.');
            if ($action === 'break') {
                $session->work_state = 'on_break';
            } elseif ($action === 'resume') {
                $session->work_state = 'working';
                $session->last_activity_at = now();
            } else {
                $session->work_state = 'work_ended';
                $session->ended_at = now();
            }
            $session->last_heartbeat_at = now();
            $session->save();
        }

        return response()->json(['message' => 'Activity status updated.', 'ended' => (bool) $session->ended_at]);
    }

    private function authorizeManager(User $viewer): void
    {
        abort_unless($viewer->isSuperAdmin() || $viewer->isTeamLeader(), 403);
    }

    private function visibleEmployees(User $viewer): Builder
    {
        $query = User::query()->where('role', User::ROLE_EMPLOYEE);
        if (! $viewer->isSuperAdmin()) {
            $teamIds = $viewer->ledTeams()->where('is_active', true)->select('id');
            $query->whereHas('teamMemberships', fn (Builder $membership) => $membership
                ->where('is_active', true)->whereIn('team_id', $teamIds)
                ->whereHas('team', fn (Builder $team) => $team->where('is_active', true)));
        }

        return $query;
    }

    private function employeeRow(User $user, ?EmployeeActivitySession $session, int $calls, int $leads): array
    {
        $status = 'Not Started';
        $heartbeatAge = null;
        if ($session) {
            if ($session->ended_at) {
                $status = 'Work Ended';
            } elseif (! $session->last_heartbeat_at || $session->last_heartbeat_at->lt(now()->subSeconds(90))) {
                $status = 'Offline';
            } elseif ($session->work_state === 'on_break') {
                $status = 'On Break';
            } elseif (! $session->is_visible) {
                $status = 'Working';
            } elseif ($session->engagement_state === 'idle') {
                $status = 'Idle';
            } else {
                $status = 'Active';
            }
            $heartbeatAge = $session->last_heartbeat_at?->diffForHumans();
        }
        $teams = $user->teamMemberships->filter(fn ($m) => $m->is_active && $m->team?->is_active)->pluck('team.name')
            ->merge($user->ledTeams->where('is_active', true)->pluck('name'))->filter()->unique()->values();
        $running = $session && ! $session->ended_at && $session->last_heartbeat_at?->gte(now()->subSeconds(90));
        $sessionSeconds = $session ? max(0, $session->work_started_at->diffInSeconds($session->ended_at ?? ($running ? now() : $session->last_heartbeat_at ?? $session->work_started_at))) : 0;

        return [
            'id' => $user->id, 'name' => $user->name, 'teams' => $teams->implode(', ') ?: 'Unassigned',
            'status' => $status, 'started_at' => $session?->work_started_at?->format('g:i A') ?? '—',
            'session_seconds' => $sessionSeconds, 'active_seconds' => $session?->active_seconds ?? 0,
            'break_seconds' => $session?->break_seconds ?? 0, 'idle_seconds' => $session?->idle_seconds ?? 0,
            'hidden_seconds' => $session?->hidden_seconds ?? 0,
            'session_running' => (bool) ($running && $status !== 'Offline'),
            'active_running' => (bool) ($running && $status === 'Active'),
            'break_running' => (bool) ($running && $status === 'On Break'),
            'idle_running' => (bool) ($running && $status === 'Idle'),
            'hidden_running' => (bool) ($running && $session && ! $session->is_visible && $status !== 'Offline'),
            'tab_switches' => $session?->tab_switch_count ?? 0,
            'calls_today' => $calls, 'leads_today' => $leads,
            'last_activity' => $session?->last_activity_at?->format('g:i:s A') ?? '—', 'last_heartbeat' => $heartbeatAge ?? '—',
            'detail_url' => route('live-activity.employee', $user),
        ];
    }

}
