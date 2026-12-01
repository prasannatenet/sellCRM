@extends('layouts.crm')

@section('title', 'Live Team Activity')

@section('content')
<div class="container-fluid py-4" data-live-activity data-snapshot-url="{{ $snapshotUrl }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 mb-1">Live Team Activity</h1><p class="text-muted mb-0">Employee work presence and CRM activity. Updates every 20 seconds.</p></div>
        <span class="small text-muted" data-updated>Loading activity…</span>
    </div>
    <div class="table-responsive border rounded bg-white">
        <table class="table table-hover align-middle mb-0" style="min-width:1900px">
            <thead class="table-light"><tr>
                <th>Employee Name</th><th>Team</th><th>Work Status</th><th>Work Started At</th><th>Current Session Duration</th><th>Active CRM Time</th><th>Break Duration</th><th>Idle Duration</th><th>CRM Tab Hidden Time</th><th>Tab Switch Count</th><th>Calls Today</th><th>Leads Worked Today</th><th>Last CRM Activity</th><th>Last Heartbeat</th><th></th>
            </tr></thead>
            <tbody data-employee-rows><tr><td colspan="15" class="text-center text-muted py-5">Loading employee activity…</td></tr></tbody>
        </table>
    </div>
</div>
<script>
(() => {
    const root = document.querySelector('[data-live-activity]');
    const body = root.querySelector('[data-employee-rows]');
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    async function refresh() {
        try {
            const response = await fetch(root.dataset.snapshotUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Could not load activity.');
            const { employees } = await response.json();
            body.innerHTML = employees.length ? employees.map(employee => `<tr>
                <td><a class="fw-semibold text-decoration-none" href="${esc(employee.detail_url)}">${esc(employee.name)}</a></td><td>${esc(employee.teams)}</td>
                <td><span class="badge rounded-pill text-bg-${employee.status === 'Active' ? 'success' : employee.status === 'Idle' ? 'warning' : employee.status === 'On Break' ? 'info' : employee.status === 'Offline' ? 'secondary' : employee.status === 'Work Ended' ? 'dark' : 'light'}">${esc(employee.status)}</span></td>
                <td class="text-nowrap">${esc(employee.started_at)}</td>
                ${[['session_seconds','session_running'],['active_seconds','active_running'],['break_seconds','break_running'],['idle_seconds','idle_running'],['hidden_seconds','hidden_running']].map(([key, running]) => `<td class="text-nowrap"><span data-duration data-seconds="${Number(employee[key]) || 0}" data-running="${employee[running] ? '1' : '0'}">${formatDuration(employee[key])}</span></td>`).join('')}
                ${['tab_switches','calls_today','leads_today','last_activity','last_heartbeat'].map(key => `<td class="text-nowrap">${esc(employee[key])}</td>`).join('')}
                <td><a class="btn btn-sm btn-outline-primary" href="${esc(employee.detail_url)}">Details</a></td></tr>`).join('') : '<tr><td colspan="15" class="text-center text-muted py-5">No employees found in your teams.</td></tr>';
            body.querySelectorAll('[data-duration]').forEach(counter => counter.dataset.receivedAt = Date.now());
            updateDurations();
            root.querySelector('[data-updated]').textContent = `Updated ${new Date().toLocaleTimeString()}`;
        } catch (error) { root.querySelector('[data-updated]').textContent = error.message; }
    }
    function formatDuration(value) {
        const seconds = Math.max(0, Math.floor(Number(value) || 0));
        return [Math.floor(seconds / 3600), Math.floor((seconds % 3600) / 60), seconds % 60]
            .map(part => String(part).padStart(2, '0')).join(':');
    }
    function updateDurations() {
        body.querySelectorAll('[data-duration]').forEach(counter => {
            let seconds = Number(counter.dataset.seconds) || 0;
            if (counter.dataset.running === '1') {
                seconds += Math.floor((Date.now() - Number(counter.dataset.receivedAt)) / 1000);
            }
            counter.textContent = formatDuration(seconds);
        });
    }
    refresh(); window.setInterval(refresh, 20000); window.setInterval(updateDurations, 1000);
})();
</script>
@endsection
