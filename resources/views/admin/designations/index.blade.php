@extends('layouts.crm')
@section('title', 'Designation Hierarchy')
@section('content')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h4 mb-1">Designation Hierarchy</h2><p class="text-secondary mb-0">Create positions and arrange their reporting order.</p></div>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Add Designation</h3>
            <form method="POST" action="{{ route('admin.designations.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label">Designation Name</label><input class="form-control" name="name" value="{{ old('name') }}" required placeholder="Designation name"></div>
                <div class="mb-3"><label class="form-label">Code <span class="text-secondary">(optional)</span></label><input class="form-control" name="code" value="{{ old('code') }}" placeholder="SM"></div>
                <div class="mb-3"><label class="form-label">Reports To</label><select class="form-select" name="parent_id"><option value="">Top level / no parent</option>@foreach($designations as $designation)<option value="{{ $designation->id }}" {{ old('parent_id') == $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>@endforeach</select></div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="handles_team" id="handles_team" value="1" {{ old('handles_team') ? 'checked' : '' }}>
                    <label class="form-check-label" for="handles_team">This designation can handle teams</label>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Permitted Tabs</label>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-secondary" type="button" data-permission-action="select">Select all</button>
                            <button class="btn btn-outline-secondary" type="button" data-permission-action="clear">Clear all</button>
                        </div>
                    </div>
                    <div class="form-text mb-2">These are the exact permissions granted to users assigned to this designation. Permissions are not inherited from parent designations.</div>
                    <div class="permission-group">
                        <div class="row g-2">
                            @foreach($permissions as $permission)
                                <div class="col-md-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked(in_array((string) $permission->id, array_map('strval', (array) old('permission_ids', [])), true))>
                                        <span class="form-check-label">{{ match ($permission->slug) {
                                            'leads' => 'Data',
                                            'imports' => 'Data Imports',
                                            'distribution' => 'Data Distribution',
                                            default => $permission->name,
                                        } }}</span>
                                        <small class="d-block text-secondary">{{ $permission->group }}</small>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label">Description <span class="text-secondary">(optional)</span></label><textarea class="form-control" name="description" rows="3">{{ old('description') }}</textarea></div>
                <button class="btn btn-primary w-100">Add to Hierarchy</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Hierarchy</h3>
            @if($roots->isEmpty())
                <p class="text-secondary mb-0">No designations have been created.</p>
            @else
                <div class="designation-tree">
                    @foreach($roots as $root)
                        <div class="border-start ps-3 mb-3">
                            @include('admin.designations.partials.node', ['designation' => $root, 'level' => 0])
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
<script>
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-permission-action]');

        if (!button) {
            return;
        }

        const shouldSelect = button.dataset.permissionAction === 'select';

        button.closest('form').querySelectorAll('input[name="permission_ids[]"]').forEach(function (permission) {
            permission.checked = shouldSelect;
        });
    });
</script>
@endsection
