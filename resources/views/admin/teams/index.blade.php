@extends('layouts.crm')
@section('title', 'Teams')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h4 mb-1">Team Management</h2><p class="text-secondary mb-0">Create teams and control member permissions.</p></div>
    <a href="{{ route('admin.teams.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Create Team</a>
</div>
<div class="crm-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Team</th><th>Code</th><th>Team Leader</th><th>Members</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($teams as $team)
                <tr>
                    <td><strong>{{ $team->name }}</strong></td>
                    <td><span class="badge text-bg-light border">{{ $team->code }}</span></td>
                    <td>{{ $team->leader?->name ?? 'Not assigned' }}</td>
                    <td>{{ $team->members->count() }}</td>
                    <td><span class="badge {{ $team->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $team->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.teams.show', $team) }}">Manage</a>
                            <form method="POST" action="{{ route('admin.teams.destroy', $team) }}" onsubmit="return confirm('Delete this team?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-5 text-secondary">No teams created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $teams->links() }}</div>
@endsection
