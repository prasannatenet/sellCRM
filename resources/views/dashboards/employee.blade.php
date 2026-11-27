@extends('layouts.crm')
@section('title', 'Employee Dashboard')
@section('content')
<div class="crm-card p-4">
    <h2 class="h5">Good {{ now()->hour < 12 ? 'morning' : 'day' }}, {{ auth()->user()->name }}</h2>
    <p class="text-secondary mb-0">Your available CRM tabs are controlled by your team permissions.</p>
</div>
@endsection
