@extends('layouts.crm')

@section('title', 'Leads')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="small text-uppercase text-success fw-semibold mb-1">Sales pipeline</div>
            <h1 class="h3 mb-1">Leads</h1>
            <p class="text-secondary mb-0">Review and update every lead across the organization.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-light text-dark fs-6">{{ number_format($totalLeads) }} leads</span>
            <span class="badge rounded-pill text-bg-success fs-6">{{ number_format($totalConverted) }} qualified</span>
            <a href="{{ route('dashboard') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
        </div>
    </div>

    <section class="crm-card p-3 mb-3">
        <form method="GET" action="{{ route('admin.leads.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1" for="converted-lead-type">Lead type</label>
                <select class="form-select" id="converted-lead-type" name="lead_type">
                    <option value="">All lead types</option>
                    @foreach($leadTypes as $leadType)
                        <option value="{{ $leadType }}" @selected($filters['lead_type'] === $leadType)>{{ $leadType }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label mb-1" for="converted-lead-search">Search</label>
                <input class="form-control" id="converted-lead-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Business, contact, owner, industry, phone, email">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a class="btn btn-light" href="{{ route('admin.leads.index') }}" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </section>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <section class="crm-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Business</th><th>Serial No.</th><th>Unique Code</th><th>Contact</th><th>Industry</th><th>City</th><th>Lead type</th><th>Owner</th><th>Updated</th><th>Update lead</th></tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        <tr>
                            <td><strong>{{ $lead->business_name ?: 'Unnamed business' }}</strong></td>
                            <td>{{ $lead->id }}</td>
                            <td><code>{{ $lead->business_code }}</code></td>
                            <td>{{ $lead->contact_name ?: '—' }}<div class="small text-secondary">{{ $lead->phone_number ?: $lead->email ?: '' }}</div></td>
                            <td>{{ $lead->industry?->name ?? '—' }}</td>
                            <td>{{ $lead->city?->name ?? '—' }}</td>
                            <td><span class="badge" style="background-color: {{ \App\Models\Data::DATA_TYPE_COLORS[$lead->data_type] ?? '#198754' }}">{{ $lead->data_type }}</span></td>
                            <td>{{ $lead->owner?->name ?? 'Unassigned' }}</td>
                            <td>{{ $lead->updated_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td>
                                <details>
                                    <summary class="btn btn-sm btn-outline-primary">Edit details</summary>
                                    <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="crm-card p-3 mt-2" style="min-width:300px; position:absolute; z-index:5; box-shadow:0 8px 24px rgba(0,0,0,.15)">
                                        @csrf
                                        @method('PUT')
                                        <div class="mb-2"><label class="form-label small mb-1" for="lead-type-{{ $lead->id }}">Lead type</label>
                                            <select class="form-select form-select-sm" id="lead-type-{{ $lead->id }}" name="data_type" required>
                                                @foreach(\App\Models\Data::DATA_TYPE_COLORS as $type => $color)
                                                    <option value="{{ $type }}" @selected($lead->data_type === $type)>{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2"><label class="form-label small mb-1" for="lead-quotation-{{ $lead->id }}">Project quotation</label><textarea class="form-control form-control-sm" id="lead-quotation-{{ $lead->id }}" name="project_quotation" rows="2">{{ $lead->project_quotation }}</textarea></div>
                                        <div class="mb-2"><label class="form-label small mb-1" for="lead-amount-{{ $lead->id }}">Client amount</label><input class="form-control form-control-sm" id="lead-amount-{{ $lead->id }}" name="client_amount" type="number" min="0" step="0.01" value="{{ $lead->client_amount }}"></div>
                                        @if($lead->callNotes->isNotEmpty())<div class="small text-secondary mb-2">Latest note: {{ $lead->callNotes->first()->note }}</div>@endif
                                        <div class="mb-2"><label class="form-label small mb-1" for="lead-note-{{ $lead->id }}">Add note</label><textarea class="form-control form-control-sm" id="lead-note-{{ $lead->id }}" name="note" rows="2" maxlength="5000"></textarea></div>
                                        <div class="d-flex justify-content-between align-items-center"><a href="{{ route('data.show', $lead) }}" class="small">Full record</a><button class="btn btn-sm btn-primary" type="submit">Save updates</button></div>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-secondary py-5">No leads match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leads->hasPages())
            <div class="p-3 d-flex justify-content-center">{{ $leads->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
</div>
@endsection
