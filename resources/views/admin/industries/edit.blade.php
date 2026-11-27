@extends('layouts.crm')
@section('title', 'Edit Industry Type')
@section('content')
<div class="mb-4">
    <h2 class="h4 mb-1">Edit Industry Type</h2>
    <p class="text-secondary mb-0">Update the industry name or its unique code.</p>
</div>
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="crm-card p-4" style="max-width: 640px">
    <form method="POST" action="{{ route('admin.industries.update', $industry) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label" for="industry-name">Industry / Business Type</label>
            <input class="form-control" id="industry-name" name="name" value="{{ old('name', $industry->name) }}" required maxlength="100">
        </div>
        <div class="mb-3">
            <label class="form-label" for="industry-code">Unique Code</label>
            <input class="form-control" id="industry-code" name="code" value="{{ old('code', $industry->code) }}" required maxlength="30" pattern="[A-Za-z0-9_-]+">
            <div class="form-text">Use letters, numbers, dashes, or underscores. Codes are saved in uppercase.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">Save Changes</button>
            <a class="btn btn-light" href="{{ route('admin.industries.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
