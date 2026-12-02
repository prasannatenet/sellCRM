@extends('layouts.crm')

@section('title', $employee->name.' Activity')

@section('content')
<div class="container-fluid py-4">
    <a href="{{ route('live-activity.index') }}" class="text-decoration-none">← Live Team Activity</a>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 my-3"><div><h1 class="h3 mb-1">{{ $employee->name }}</h1><div class="text-muted">{{ $employee->email }} · {{ $teams->join(', ') ?: 'Unassigned' }}</div></div><span class="badge text-bg-light">Employee activity history</span></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-semibold">Work Sessions</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Started</th><th>Ended</th><th>Session Duration</th><th>Active CRM</th><th>Break</th><th>Idle</th><th>Hidden</th><th>Tab Switches</th><th>Last Heartbeat</th></tr></thead><tbody>
        @forelse($sessions as $item)<tr><td>{{ $item->work_started_at->format('M j, Y g:i A') }}</td><td>{{ $item->ended_at?->format('M j, Y g:i A') ?? 'In progress / offline' }}</td><td>{{ gmdate('H:i:s', max(0, $item->work_started_at->diffInSeconds($item->ended_at ?? ($item->last_heartbeat_at ?? $item->work_started_at)))) }}</td><td>{{ gmdate('H:i:s', $item->active_seconds) }}</td><td>{{ gmdate('H:i:s', $item->break_seconds) }}</td><td>{{ gmdate('H:i:s', $item->idle_seconds) }}</td><td>{{ gmdate('H:i:s', $item->hidden_seconds) }}</td><td>{{ $item->tab_switch_count }}</td><td>{{ $item->last_heartbeat_at?->format('M j, Y g:i:s A') ?? '—' }}</td></tr>
        @empty<tr><td colspan="9" class="text-center text-muted py-4">No work sessions recorded.</td></tr>@endforelse
        </tbody></table></div><div class="card-body">{{ $sessions->links() }}</div></div>
    <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">CRM Lead Activity</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Lead</th><th>Unique Code</th><th>Activity</th><th>Time</th></tr></thead><tbody>
        @forelse($activities as $activity)<tr><td>{{ $activity->data?->business_name ?? 'Lead removed' }}</td><td><code>{{ $activity->data?->business_code ?? '—' }}</code></td><td>{{ str_replace('_', ' ', ucfirst($activity->event_type)) }}</td><td>{{ $activity->occurred_at->format('M j, Y g:i A') }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-muted py-4">No lead activity recorded.</td></tr>@endforelse
        </tbody></table></div><div class="card-body">{{ $activities->links() }}</div></div>
</div>
@endsection
