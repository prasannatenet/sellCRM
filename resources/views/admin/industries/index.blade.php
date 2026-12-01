@extends('layouts.crm')
@section('title', 'Industry Types')
@section('content')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
<div class="mb-4">
    <h2 class="h4 mb-1">Industry Types</h2>
    <p class="text-secondary mb-0">Create business industries and assign each a unique code for data classification.</p>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Add Industry Type</h3>
            <form method="POST" action="{{ route('admin.industries.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="industry-name">Industry / Business Type</label>
                    <input class="form-control" id="industry-name" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Packer &amp; Mover">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="industry-code">Unique Code</label>
                    <input class="form-control" id="industry-code" name="code" value="{{ old('code') }}" required maxlength="30" pattern="[A-Za-z0-9_-]+" placeholder="PACKER_MOVER">
                    <div class="form-text">Use letters, numbers, dashes, or underscores. Codes are saved in uppercase.</div>
                </div>
                <button class="btn btn-primary">Add Industry</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="crm-card p-4">
            <h3 class="h5 mb-3">Industries</h3>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Industry / Business Type</th><th>Unique Code</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($industries as $industry)
                            <tr>
                                <td>{{ $industry->name }}</td>
                                <td><span class="badge text-bg-light border">{{ $industry->code }}</span></td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.industries.edit', $industry) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.industries.destroy', $industry) }}" onsubmit="return confirm('Delete this industry type?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-secondary">No industry types have been created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
