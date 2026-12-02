@extends('layouts.crm')
@section('title', 'Distribute Data')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 mb-1">Distribute Data</h2>
        <p class="text-secondary mb-0">{{ $scopeLabel }}</p>
    </div>
    @if($returnToAllocations ?? false)
        <a href="{{ route('data.distribution.allocations', array_filter(['month' => in_array($scope['month'], ['unassigned', 'all'], true) ? null : $scope['month'], 'industry' => $scope['industry'], 'city' => $scope['city'], 'unallocated' => ($scope['unallocated'] ?? false) ? 1 : null, 'search' => $scope['search'] ?: null], fn ($value) => $value !== null)) }}" class="btn btn-light">
            <i class="bi bi-arrow-left me-1"></i> Back to allocations
        </a>
    @else
        <a href="{{ route('data.index', array_filter([
            'month' => $scope['month'],
            'industry' => $scope['industry'],
            'city' => $scope['city'],
            'status' => $scope['status'] ?: null,
            'search' => $scope['search'] ?: null,
        ], fn ($value) => $value !== null)) }}" class="btn btn-light">
            <i class="bi bi-arrow-left me-1"></i> Back to data
        </a>
    @endif
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="crm-card p-4">
    @include('data.partials.distribution-form')
</section>
@endsection
