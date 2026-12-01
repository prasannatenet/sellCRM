<div class="mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3 p-3 rounded border bg-light">
        <div>
            <div class="fw-semibold">{{ $designation->name }} @if($designation->code)<span class="badge text-bg-light border ms-1">{{ $designation->code }}</span>@endif</div>
            @if($designation->handles_team)<div class="small text-secondary mt-1"><i class="bi bi-check-circle"></i> Handles teams</div>@endif
        </div>
        <div class="d-flex gap-1">
            <form method="POST" action="{{ route('admin.designations.move', $designation) }}">
                @csrf
                <input type="hidden" name="direction" value="up">
                <button class="btn btn-sm btn-outline-secondary" title="Move up" aria-label="Move {{ $designation->name }} up"><i class="bi bi-arrow-up"></i></button>
            </form>
            <form method="POST" action="{{ route('admin.designations.move', $designation) }}">
                @csrf
                <input type="hidden" name="direction" value="down">
                <button class="btn btn-sm btn-outline-secondary" title="Move down" aria-label="Move {{ $designation->name }} down"><i class="bi bi-arrow-down"></i></button>
            </form>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-designation-{{ $designation->id }}">Edit</button>
            <form method="POST" action="{{ route('admin.designations.destroy', $designation) }}" onsubmit="return confirm('Permanently delete this designation? Assigned employees will become unassigned, and child designations will become top-level.')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
        </div>
    </div>
    <div class="collapse mt-2" id="edit-designation-{{ $designation->id }}">
        <form method="POST" action="{{ route('admin.designations.update', $designation) }}" class="permission-group">
            @csrf @method('PUT')
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label">Name</label><input class="form-control form-control-sm" name="name" value="{{ $designation->name }}" required></div>
                <div class="col-md-6"><label class="form-label">Code</label><input class="form-control form-control-sm" name="code" value="{{ $designation->code }}"></div>
                <div class="col-md-12"><label class="form-label">Reports To</label><select class="form-select form-select-sm" name="parent_id"><option value="">Top level / no parent</option>@foreach($designations as $option)<option value="{{ $option->id }}" {{ $designation->parent_id == $option->id ? 'selected' : '' }}>{{ $option->name }}</option>@endforeach</select></div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="handles_team" id="handles-team-{{ $designation->id }}" value="1" {{ $designation->handles_team ? 'checked' : '' }}>
                        <label class="form-check-label" for="handles-team-{{ $designation->id }}">This designation can handle teams</label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Permitted Tabs</label>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-secondary" type="button" data-permission-action="select">Select all</button>
                            <button class="btn btn-outline-secondary" type="button" data-permission-action="clear">Clear all</button>
                        </div>
                    </div>
                    <div class="form-text mb-2">Exact permissions for users assigned to this designation; parent permissions are not inherited.</div>
                    <div class="permission-group">
                        <div class="row g-2">
                            @foreach($permissions as $permission)
                                <div class="col-md-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked($designation->permissions->contains('id', $permission->id))>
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
                <div class="col-12"><label class="form-label">Description</label><textarea class="form-control form-control-sm" name="description" rows="2">{{ $designation->description }}</textarea></div>
            </div>
            <div class="d-flex justify-content-between mt-3">
                <button class="btn btn-sm btn-primary">Save</button>
            </div>
        </form>
    </div>
    @foreach($designation->children->sortBy([['sort_order', 'asc'], ['name', 'asc']]) as $child)
        <div class="ms-4 mt-3 border-start ps-3">
            @include('admin.designations.partials.node', ['designation' => $child, 'level' => $level + 1])
        </div>
    @endforeach
</div>
