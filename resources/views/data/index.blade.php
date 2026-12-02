@extends('layouts.crm')
@section('title', 'Data')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 mb-1">Data</h2>
        <p class="text-secondary mb-0">{{ auth()->user()->isSuperAdmin() ? 'All imported data' : 'Data assigned to you' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('data.imports.sample') }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Sample CSV</a>
    @if(auth()->user()->hasPermission('imports'))
        <a href="{{ route('data.imports.index') }}" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Import CSV</a>
    @endif
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif


@if($selectedIndustry === null)
    <div class="row g-3">
        @forelse($industryFolders as $folder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="crm-card p-4 d-flex flex-column gap-3 h-100">
                    <a href="{{ route('data.index', ['industry' => $folder['industry']]) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-info"></i>
                        <span>
                            <strong class="d-block">{{ $folder['label'] }}</strong>
                            <span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('record', $folder['count']) }}</span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="crm-card p-4 text-secondary">No industry folders yet.</div></div>
        @endforelse
        @if($unassignedIndustryCount > 0)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="crm-card p-4 d-flex flex-column gap-3 h-100">
                    <a href="{{ route('data.index', ['industry' => 'unassigned']) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-secondary"></i>
                        <span>
                            <strong class="d-block">Unassigned industry</strong>
                            <span class="small text-secondary">{{ number_format($unassignedIndustryCount) }} {{ \Illuminate\Support\Str::plural('record', $unassignedIndustryCount) }}</span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            </div>
        @endif
        @if($industryFolders->isEmpty() && $unassignedIndustryCount === 0)
            <div class="col-12"><div class="crm-card p-4 text-secondary">No industry folders yet.</div></div>
        @endif
    </div>
@elseif($selectedCity === null)
    <div class="d-flex align-items-center gap-3 mb-3">
        <a href="{{ route('data.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Industry folders</a>
        <div>
            <h3 class="h5 mb-1"><i class="bi bi-folder2-open me-2 text-info"></i>{{ $selectedIndustryLabel }}</h3>
            <div class="small text-secondary">Choose a city to view its data.</div>
        </div>
    </div>
    @if($industryAnalysis)
        @php($industryTotal = max(1, $industryAnalysis['total']))
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3"><div class="crm-card p-3 h-100"><div class="small text-secondary">Total records</div><div class="h3 mb-0 mt-1">{{ number_format($industryAnalysis['total']) }}</div><div class="small text-secondary mt-2">{{ number_format($industryAnalysis['recent']) }} added in the last 30 days</div></div></div>
            <div class="col-sm-6 col-xl-3"><div class="crm-card p-3 h-100"><div class="small text-secondary">Cities covered</div><div class="h3 mb-0 mt-1">{{ number_format($industryAnalysis['cities']) }}</div><div class="small text-secondary mt-2">{{ number_format($industryAnalysis['unassigned_city']) }} without a city</div></div></div>
            <div class="col-sm-6 col-xl-3"><div class="crm-card p-3 h-100"><div class="small text-secondary">Callable records</div><div class="h3 mb-0 mt-1">{{ number_format($industryAnalysis['with_phone']) }}</div><div class="small text-secondary mt-2">{{ number_format($industryAnalysis['with_phone'] / $industryTotal * 100, 1) }}% have a phone number</div></div></div>
            <div class="col-sm-6 col-xl-3"><div class="crm-card p-3 h-100"><div class="small text-secondary">Contact coverage</div><div class="h3 mb-0 mt-1">{{ number_format($industryAnalysis['with_email']) }}</div><div class="small text-secondary mt-2">{{ number_format($industryAnalysis['with_email'] / $industryTotal * 100, 1) }}% have email · {{ number_format($industryAnalysis['with_website']) }} have a website</div></div></div>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="crm-card p-3 h-100">
                    <h3 class="h6 mb-3">Lead type breakdown</h3>
                    @forelse($industryAnalysis['statuses'] as $status)
                        @php($statusColor = \App\Models\Data::DATA_TYPE_COLORS[$status->label] ?? '#64748b')
                        <div class="mb-3">
                            <div class="d-flex justify-content-between gap-2 small mb-1"><span>{{ $status->label }}</span><strong>{{ number_format($status->total) }}</strong></div>
                            <div class="progress" role="img" aria-label="{{ $status->label }}: {{ $status->total }} records"><div class="progress-bar" style="width: {{ min(100, $status->total / $industryTotal * 100) }}%; background-color: {{ $statusColor }}"></div></div>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0">No records to analyze.</p>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-4">
                <div class="crm-card p-3 h-100">
                    <h3 class="h6 mb-3">Records by data month</h3>
                    @forelse($industryAnalysis['months'] as $month)
                        @php($monthMaximum = max(1, (int) $industryAnalysis['months']->max('total')))
                        <div class="mb-3">
                            <div class="d-flex justify-content-between gap-2 small mb-1"><span>{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $month->label)->format('M Y') }}</span><strong>{{ number_format($month->total) }}</strong></div>
                            <div class="progress"><div class="progress-bar bg-info" style="width: {{ min(100, $month->total / $monthMaximum * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0">No data-month values are available.</p>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-4">
                <div class="crm-card p-3 h-100">
                    <h3 class="h6 mb-3">Record ownership</h3>
                    @forelse($industryAnalysis['owners'] as $ownerGroup)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                            <span>{{ $ownerGroup->owner?->name ?? 'Unassigned' }}</span>
                            <strong>{{ number_format($ownerGroup->total) }}</strong>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0">No ownership data is available.</p>
                    @endforelse
                    <div class="small text-secondary mt-3">{{ number_format($industryAnalysis['with_meeting']) }} records have meeting dates.</div>
                </div>
            </div>
        </div>
    @endif
    <div class="row g-3">
        @foreach($cityFolders as $folder)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="crm-card p-4 d-flex flex-column gap-3 h-100">
                    <a href="{{ route('data.index', ['industry' => $selectedIndustry, 'city' => $folder['city']]) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-success"></i>
                        <span>
                            <strong class="d-block">{{ $folder['label'] }}</strong>
                            <span class="small text-secondary">{{ number_format($folder['count']) }} {{ \Illuminate\Support\Str::plural('record', $folder['count']) }}</span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            </div>
        @endforeach
        @if($unassignedCityCount > 0)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="crm-card p-4 d-flex flex-column gap-3 h-100">
                    <a href="{{ route('data.index', ['industry' => $selectedIndustry, 'city' => 'unassigned']) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <i class="bi bi-folder-fill fs-2 text-secondary"></i>
                        <span>
                            <strong class="d-block">Unassigned city</strong>
                            <span class="small text-secondary">{{ number_format($unassignedCityCount) }} {{ \Illuminate\Support\Str::plural('record', $unassignedCityCount) }}</span>
                        </span>
                        <i class="bi bi-chevron-right ms-auto text-secondary"></i>
                    </a>
                </div>
            </div>
        @endif
        @if($cityFolders->isEmpty() && $unassignedCityCount === 0)
            <div class="col-12"><div class="crm-card p-4 text-secondary">No city folders for this industry.</div></div>
        @endif
    </div>
@else
    <div class="d-flex align-items-center gap-3 mb-3">
        <a href="{{ route('data.index', ['industry' => $selectedIndustry]) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> City folders</a>
        <h3 class="h5 mb-0"><i class="bi bi-folder2-open me-2 text-success"></i>{{ $selectedCityLabel }}</h3>
    </div>
    <div id="data-status-notification" class="alert d-none" role="status" aria-live="polite"></div>
    <form method="GET" action="{{ route('data.index') }}" class="crm-card p-3 mb-3">
                <input type="hidden" name="industry" value="{{ $selectedIndustry }}">
        <input type="hidden" name="city" value="{{ $selectedCity }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label mb-1" for="data-search">Search data</label>
                <input
                    class="form-control"
                    id="data-search"
                    name="search"
                    type="search"
                    value="{{ $searchQuery }}"
                    placeholder="Business, contact, phone, or email"
                >
            </div>
            <div class="col-md-4">
                <label class="form-label mb-1" for="data-status-filter">Data type</label>
                <select class="form-select" id="data-status-filter" name="status">
                    <option value="">All data types</option>
                    @foreach(\App\Models\Data::DATA_TYPE_COLORS as $dataType => $color)
                        <option value="{{ $dataType }}" @selected($selectedStatus === $dataType)>{{ $dataType }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a class="btn btn-light" href="{{ route('data.index', ['industry' => $selectedIndustry, 'city' => $selectedCity]) }}">Clear</a>
            </div>
        </div>
    </form>
    <style>
        .data-business-name,
        .data-contact,
        .data-phone,
        .data-email {
            font-size: 14px;
        }

        .data-table-scroll { display: block; width: 100%; max-width: 100%; overflow-x: auto !important; overflow-y: hidden; overscroll-behavior-x: contain; -webkit-overflow-scrolling: touch; }
        .data-table { width: max-content !important; min-width: 2200px; table-layout: auto !important; }
        .data-table th, .data-table td { vertical-align: middle; padding: .75rem; }
        .data-table th { white-space: nowrap; }
        .data-table td { white-space: nowrap; }
        .data-table .data-business-name { min-width: 220px; }
        .data-table .data-industry { min-width: 160px; }
        .data-table .data-contact { min-width: 150px; }
        .data-table .data-phone,
        .data-table .data-business-number { min-width: 155px; white-space: nowrap; }
        .data-table .data-url { min-width: 220px; white-space: nowrap; }
        .data-table .data-email { min-width: 230px; white-space: nowrap; }
        .data-table .data-data-type { min-width: 170px; }
        .data-table .data-date { min-width: 155px; white-space: nowrap; }
        .data-table .data-notes { min-width: 280px; max-width: 360px; white-space: normal; overflow-wrap: anywhere; }
        .data-table .data-owner { min-width: 160px; }
        .data-table .data-action { min-width: 150px; }
        .data-table .data-type-form,
        .data-table .data-type-select { min-width: 145px; }
    </style>
    <div class="crm-card">
        <div class="table-responsive data-table-scroll" tabindex="0" aria-label="Scrollable data table">
            <table class="table align-middle mb-0 data-table">
                <thead class="table-light">
                    <tr>
                        <th class="data-business-name">Business</th>
                        <th>Serial No.</th>
                        <th>Unique Code</th>
                        <th>Industry</th>
                        <th>Contact</th>
                        <th>Phone</th>
                        <th>Business No.</th>
                        <th>Website</th>
                        <th>LinkedIn</th>
                        <th>Facebook</th>
                        <th>Instagram</th>
                        <th>Email</th>
                        <th>Data Type</th>
                        <th>Calling Date</th>
                        <th>Meeting Start Date</th>
                        <th>Meeting Due Date</th>
                        <th>Meeting Date &amp; Time</th>
                        <th>Notes</th>
                        <th>Owner</th>
                        <th class="text-end data-action">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataRecords as $dataRecord)
                        <tr>
                            <td class="data-business-name"><strong>{{ $dataRecord->business_name }}</strong></td>
                            <td>{{ $dataRecord->id }}</td>
                            <td><code>{{ $dataRecord->business_code }}</code></td>
                            <td class="data-industry">{{ $dataRecord->industry?->name ?? 'Unassigned' }}</td>
                            <td class="data-contact">{{ $dataRecord->contact_name ?: '-' }}</td>
                            <td class="data-phone">
                                @if($dataRecord->phone_number)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $dataRecord->phone_number) }}" class="data-phone text-decoration-none js-call-link" data-business-name="{{ $dataRecord->business_name }}" data-call-log-url="{{ route('data.call-logs.store', $dataRecord) }}" data-phone-number="{{ $dataRecord->phone_number }}" aria-label="Call {{ $dataRecord->business_name }} at {{ $dataRecord->phone_number }}">{{ $dataRecord->phone_number }}</a>
                                @else
                                    <span class="data-phone">-</span>
                                @endif
                            </td>
                            <td class="data-business-number">{{ $dataRecord->business_number ?: '-' }}</td>
                            <td class="data-url">@if($dataRecord->website)<a href="{{ \Illuminate\Support\Str::startsWith($dataRecord->website, ['http://', 'https://']) ? $dataRecord->website : 'https://'.$dataRecord->website }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->website }}</a>@else-@endif</td>
                            <td class="data-url">@if($dataRecord->linkedin_url)<a href="{{ $dataRecord->linkedin_url }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->linkedin_url }}</a>@else-@endif</td>
                            <td class="data-url">@if($dataRecord->facebook)<a href="{{ $dataRecord->facebook }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->facebook }}</a>@else-@endif</td>
                            <td class="data-url">@if($dataRecord->instagram)<a href="{{ $dataRecord->instagram }}" target="_blank" rel="noopener noreferrer">{{ $dataRecord->instagram }}</a>@else-@endif</td>
                            <td class="data-email">
                                @if($dataRecord->email)
                                    <a href="mailto:{{ $dataRecord->email }}" class="data-email text-decoration-none">{{ $dataRecord->email }}</a>
                                @else
                                    <span class="data-email">-</span>
                                @endif
                            </td>
                            <td class="data-data-type">
                                @php($dataTypeColors = \App\Models\Data::DATA_TYPE_COLORS)
                                @php($dataTypeColor = $dataTypeColors[$dataRecord->data_type] ?? '#64748b')
                                <form method="POST" action="{{ route('data.data-type.update', $dataRecord) }}" class="data-type-form">
                                    @csrf
                                    @method('PATCH')
                                    <select
                                        class="form-select form-select-sm data-type-select"
                                        name="data_type"
                                        aria-label="Data type for {{ $dataRecord->business_name }}"
                                        data-color="{{ $dataTypeColor }}"
                                        data-current-value="{{ $dataRecord->data_type }}"
                                        style="color: {{ $dataTypeColor }}"
                                        required
                                    >
                                        @unless(array_key_exists($dataRecord->data_type, $dataTypeColors))
                                            <option value="" selected disabled>
                                                {{ $dataRecord->data_type ? 'Current: '.$dataRecord->data_type.' — choose a value' : 'Select data type' }}
                                            </option>
                                        @endunless
                                        @foreach($dataTypeColors as $dataType => $color)
                                            <option
                                                value="{{ $dataType }}"
                                                data-color="{{ $color }}"
                                                style="color: {{ $color }}"
                                                @selected($dataRecord->data_type === $dataType)
                                            >{{ $dataType }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button class="btn btn-sm btn-outline-primary mt-1">Update</button></noscript>
                                </form>
                            </td>
                            <td class="data-date">{{ $dataRecord->calling_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="data-date">{{ $dataRecord->meeting_start_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="data-date">{{ $dataRecord->meeting_due_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="data-date">{{ $dataRecord->meeting_date?->format('Y-m-d') ?? '-' }} {{ $dataRecord->meeting_start ? substr($dataRecord->meeting_start, 0, 5) : '' }}{{ $dataRecord->meeting_end ? ' - '.substr($dataRecord->meeting_end, 0, 5) : '' }}</td>
                            <td class="data-notes">{{ $dataRecord->notes ?: '-' }}</td>
                            <td class="data-owner">{{ $dataRecord->owner?->name ?? 'Unassigned' }}</td>
                            <td class="text-end data-action">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <a href="{{ route('data.show', $dataRecord) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Full details
                                </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="20" class="text-center py-5 text-secondary">No data found in this city.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="crm-card p-3 mt-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="small text-secondary">
                Showing {{ $dataRecords->firstItem() ?? 0 }} to {{ $dataRecords->lastItem() ?? 0 }} of {{ $dataRecords->total() }} data records
            </div>
            <div class="d-flex justify-content-center">
                {{ $dataRecords->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
    <script>
        const dataStatusNotification = document.getElementById('data-status-notification');
        const selectedStatusFilter = document.getElementById('data-status-filter').value;

        function showDataStatusNotification(message, isError = false) {
            dataStatusNotification.textContent = message;
            dataStatusNotification.className = `alert ${isError ? 'alert-danger' : 'alert-success'}`;
        }

        document.querySelectorAll('.data-type-select').forEach((select) => {
            select.addEventListener('change', async () => {
                const form = select.form;
                const previousValue = select.dataset.currentValue;
                const formData = new FormData(form);
                select.style.color = select.selectedOptions[0].dataset.color;
                select.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || Object.values(result.errors || {}).flat().join(' ') || 'Unable to update data type.');
                    }

                    select.dataset.currentValue = result.data_type;
                    select.closest('tr').dataset.dataType = result.data_type;
                    showDataStatusNotification(result.message);

                    if (selectedStatusFilter && selectedStatusFilter !== result.data_type) {
                        select.closest('tr').remove();
                    }
                } catch (error) {
                    select.value = previousValue;
                    select.style.color = select.selectedOptions[0]?.dataset.color || select.dataset.color;
                    showDataStatusNotification(error.message || 'Unable to update data type. Please try again.', true);
                } finally {
                    select.disabled = false;
                }
            });
        });
    </script>
@endif

@endsection
