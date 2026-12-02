@extends('layouts.crm')

@section('title', 'My Activity')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4"><h1 class="h3 mb-1">My Activity</h1><p class="text-muted mb-0">Your work session and CRM activity record.</p></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">Today's session: <strong>{{ $session?->work_started_at?->format('g:i A') ?? 'Not started' }}</strong>
            @if($session?->ended_at) <span class="badge text-bg-dark ms-2">Work Ended</span>
            @elseif($session?->work_state === 'on_break') <span class="badge text-bg-info ms-2">On Break</span>
            @elseif($session) <span class="badge text-bg-success ms-2">Working</span> @endif
        </span>
        @if(! $session || $session->ended_at)
            <button class="btn btn-success" data-activity-action="start">Start Work</button>
        @else
            @if($session->work_state === 'on_break') <button class="btn btn-success" data-activity-action="resume">Resume Work</button>
            @else <button class="btn btn-outline-warning" data-activity-action="break">Start Break</button> @endif
            <button class="btn btn-outline-danger" data-activity-action="end">End Work</button>
        @endif
    </div></div>
    <div class="row g-4">
        <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">My Work Sessions</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Started</th><th>Ended</th><th>Session</th><th>Active</th><th>Break</th><th>Idle</th><th>Hidden</th><th>Tab Switches</th></tr></thead><tbody>
            @forelse($sessions as $item)<tr><td>{{ $item->work_started_at->format('M j, Y g:i A') }}</td><td>{{ $item->ended_at?->format('M j, Y g:i A') ?? 'In progress' }}</td><td>{{ gmdate('H:i:s', max(0, $item->work_started_at->diffInSeconds($item->ended_at ?? ($item->last_heartbeat_at ?? $item->work_started_at)))) }}</td><td>{{ gmdate('H:i:s', $item->active_seconds) }}</td><td>{{ gmdate('H:i:s', $item->break_seconds) }}</td><td>{{ gmdate('H:i:s', $item->idle_seconds) }}</td><td>{{ gmdate('H:i:s', $item->hidden_seconds) }}</td><td>{{ $item->tab_switch_count }}</td></tr>
            @empty<tr><td colspan="8" class="text-center text-muted py-4">No sessions recorded yet.</td></tr>@endforelse
            </tbody></table></div><div class="card-body">{{ $sessions->links() }}</div></div></div>
        <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Leads I Worked On</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Lead</th><th>Unique Code</th><th>Activity</th><th>Time</th></tr></thead><tbody>
            @forelse($activities as $activity)<tr><td>{{ $activity->data?->business_name ?? 'Lead removed' }}</td><td><code>{{ $activity->data?->business_code ?? '—' }}</code></td><td>{{ str_replace('_', ' ', ucfirst($activity->event_type)) }}</td><td>{{ $activity->occurred_at->format('M j, Y g:i A') }}</td></tr>
            @empty<tr><td colspan="4" class="text-center text-muted py-4">No lead activity recorded yet.</td></tr>@endforelse
            </tbody></table></div><div class="card-body">{{ $activities->links() }}</div></div></div>
    </div>
</div>
<script>
document.querySelectorAll('[data-activity-action]').forEach(button => button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        const response = await fetch(@json(route('employee-activity.state')), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN':@json(csrf_token()), 'Accept':'application/json' }, body: JSON.stringify({ action:button.dataset.activityAction }) });
        const result = await response.json(); if (!response.ok) throw new Error(result.message || 'Could not update status.'); location.reload();
    } catch (error) { alert(error.message); button.disabled = false; }
}));
</script>
@endsection
