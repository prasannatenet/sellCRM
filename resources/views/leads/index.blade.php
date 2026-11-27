@extends('layouts.crm')
@section('title', 'Leads')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 mb-1">Leads</h2>
        <p class="text-secondary mb-0">{{ auth()->user()->isSuperAdmin() ? 'All imported leads' : 'Leads assigned to you' }}</p>
    </div>
    @if(auth()->user()->hasPermission('imports'))
        <a href="{{ route('leads.imports.index') }}" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Import CSV</a>
    @endif
</div>

@if($selectedMonth === null)
    <div class="row g-3">
        @forelse($monthFolders as $folder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route('leads.index', ['month' => $folder['month']]) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                    <i class="bi bi-folder-fill fs-2 text-warning"></i>
                    <span>
                        <strong class="d-block">{{ $folder['label'] }}</strong>
                        <span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('lead', $folder['count']) }}</span>
                    </span>
                    <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="crm-card p-4 text-secondary">No month folders yet.</div></div>
        @endforelse
        @if($unassignedCount > 0)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route('leads.index', ['month' => 'unassigned']) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                    <i class="bi bi-folder-fill fs-2 text-secondary"></i>
                    <span>
                        <strong class="d-block">No month assigned</strong>
                        <span class="small text-secondary">{{ number_format($unassignedCount) }} {{ \Illuminate\Support\Str::plural('lead', $unassignedCount) }}</span>
                    </span>
                    <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                </a>
            </div>
        @endif
    </div>
@elseif($selectedIndustry === null)
    <div class="d-flex align-items-center gap-3 mb-3">
        <a href="{{ route('leads.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Month folders</a>
        <div>
            <h3 class="h5 mb-1"><i class="bi bi-folder2-open me-2 text-warning"></i>{{ $selectedMonthLabel }}</h3>
            <div class="small text-secondary">Choose an industry to view its leads.</div>
        </div>
    </div>
    <div class="row g-3">
        @foreach($industryFolders as $folder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route('leads.index', ['month' => $selectedMonth, 'industry' => $folder['industry']]) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                    <i class="bi bi-folder-fill fs-2 text-info"></i>
                    <span>
                        <strong class="d-block">{{ $folder['label'] }}</strong>
                        <span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('lead', $folder['count']) }}</span>
                    </span>
                    <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                </a>
            </div>
        @endforeach
        @if($unassignedIndustryCount > 0)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route('leads.index', ['month' => $selectedMonth, 'industry' => 'unassigned']) }}" class="crm-card p-4 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                    <i class="bi bi-folder-fill fs-2 text-secondary"></i>
                    <span>
                        <strong class="d-block">Unassigned industry</strong>
                        <span class="small text-secondary">{{ number_format($unassignedIndustryCount) }} {{ \Illuminate\Support\Str::plural('lead', $unassignedIndustryCount) }}</span>
                    </span>
                    <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                </a>
            </div>
        @endif
        @if($industryFolders->isEmpty() && $unassignedIndustryCount === 0)
            <div class="col-12"><div class="crm-card p-4 text-secondary">No industry folders for this month.</div></div>
        @endif
    </div>
@else
    <div class="d-flex align-items-center gap-3 mb-3">
        <a href="{{ route('leads.index', ['month' => $selectedMonth]) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Industry folders</a>
        <h3 class="h5 mb-0"><i class="bi bi-folder2-open me-2 text-info"></i>{{ $selectedIndustryLabel }}</h3>
    </div>
    <div class="crm-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Business</th>
                        <th>Industry</th>
                        <th>Contact</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Lead Type</th>
                        {{-- <th>Meeting Dates</th> --}}
                        <th>Owner</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        <tr>
                            <td><strong>{{ $lead->business_name }}</strong></td>
                            <td>{{ $lead->industry?->name ?? 'Unassigned' }}</td>
                            <td>{{ $lead->contact_name ?: '-' }}</td>
                            <td>{{ $lead->phone_number ?: '-' }}</td>
                            <td>{{ $lead->email ?: '-' }}</td>
                            <td>{{ $lead->lead_type ?: '-' }}</td>
                            {{-- <td>
                                @if($lead->meeting_start_date || $lead->meeting_due_date || $lead->meeting_date)
                                    @if($lead->meeting_start_date)
                                        Start: {{ $lead->meeting_start_date->format('Y-m-d') }}
                                    @endif
                                    @if($lead->meeting_due_date)
                                        {{ $lead->meeting_start_date ? ' | ' : '' }}Due: {{ $lead->meeting_due_date->format('Y-m-d') }}
                                    @endif
                                    @if($lead->meeting_date)
                                        {{ $lead->meeting_start_date || $lead->meeting_due_date ? ' | ' : '' }}
                                        {{ $lead->meeting_date->format('Y-m-d') }}
                                        {{ $lead->meeting_start ? substr($lead->meeting_start, 0, 5) : '' }}
                                        {{ $lead->meeting_end ? '-'.substr($lead->meeting_end, 0, 5) : '' }}
                                    @endif
                                @else
                                    -
                                @endif
                            </td> --}}
                            <td>{{ $lead->owner?->name ?? 'Unassigned' }}</td>
                            <td class="text-end">
                                <a href="{{ route('leads.show', $lead) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Full details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-5 text-secondary">No leads found for this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="crm-card p-3 mt-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="small text-secondary">
                Showing {{ $leads->firstItem() ?? 0 }} to {{ $leads->lastItem() ?? 0 }} of {{ $leads->total() }} leads
            </div>
            <div class="d-flex justify-content-center">
                {{ $leads->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endif
@endsection
