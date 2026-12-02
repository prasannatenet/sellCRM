@extends('layouts.crm')
@section('title', 'Calls')
@section('content')




@php($canEditCalls = auth()->user()->hasPermission('data') || auth()->user()->hasPermission('calls'))
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Calls</h2>
        <p class="text-secondary mb-0">Records assigned to you or shared with your active team.</p>
    </div>
</div>

<form method="GET" action="{{ route('calls.index') }}" class="crm-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-6 col-xl-4">
            <label class="form-label mb-1" for="calls-search">Search all details</label>
            <input class="form-control" id="calls-search" type="search" name="search" value="{{ $search }}" placeholder="Business, contact, numbers, links, notes, dates…">
        </div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label mb-1" for="calls-industry">Industry</label>
            <select class="form-select" id="calls-industry" name="industry"><option value="">All industries</option>@foreach($industries as $industry)<option value="{{ $industry->id }}" @selected(($filters['industry'] ?? '') == $industry->id)>{{ $industry->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label mb-1" for="calls-city">City</label>
            <select class="form-select" id="calls-city" name="city"><option value="">All cities</option>@foreach($cities as $city)<option value="{{ $city->id }}" @selected(($filters['city'] ?? '') == $city->id)>{{ $city->name }}{{ $city->state ? ', '.$city->state->name : '' }}</option>@endforeach</select>
        </div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label mb-1" for="calls-type">Lead type</label>
            <select class="form-select" id="calls-type" name="data_type"><option value="">All lead types</option>@foreach(\App\Models\Data::DATA_TYPE_COLORS as $type => $color)<option value="{{ $type }}" @selected(($filters['data_type'] ?? '') === $type)>{{ $type }}</option>@endforeach</select>
        </div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label mb-1" for="calls-owner">Owner</label>
            <select class="form-select" id="calls-owner" name="owner"><option value="">All owners</option>@foreach($owners as $owner)<option value="{{ $owner->id }}" @selected(($filters['owner'] ?? '') == $owner->id)>{{ $owner->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label mb-1" for="calls-month">Data month</label>
            <input class="form-control" id="calls-month" type="month" name="month" value="{{ $filters['month'] ?? '' }}">
        </div>
        <div class="col-12 d-flex gap-2 justify-content-end">
            <a class="btn btn-light" href="{{ route('calls.index') }}">Clear filters</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Apply filters</button>
        </div>
    </div>
</form>

<div id="calls-notification" class="alert d-none" role="status" aria-live="polite"></div>
@if(session('success'))<div class="alert alert-success border-0 shadow-sm" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger border-0 shadow-sm" role="alert">{{ $errors->first() }}</div>@endif
@forelse($recordGroups as $group)
<div class="d-flex flex-wrap align-items-center gap-2 mt-4 mb-2">
    <h3 class="h6 mb-0">{{ $group['industry'] }}</h3>
    <span class="text-secondary">/</span>
    <span class="text-secondary">{{ $group['city'] }}</span>
    <span class="badge text-bg-light ms-auto">{{ $group['records']->count() }} {{ \Illuminate\Support\Str::plural('record', $group['records']->count()) }}</span>
</div>
<div class="crm-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Business</th>
                    <th>Unique Code</th>
                    <th>Contact</th>
                    <th>Phone</th>
                    <th>Business No.</th>
                    <th>Email</th>
                    <th>Lead Type</th>
                    <th>Owner</th>
                    @if($canViewCallDetails)<th>Project Quotation</th><th>Client Amount</th>@endif
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($group['records'] as $record)
                    @php($phone = $record->phone_number ?: $record->business_number)
                    @php($whatsAppNumber = $phone ? preg_replace('/\D+/', '', $phone) : '')
                    @php($whatsAppNumber = $whatsAppNumber ? '91'.(str_starts_with($whatsAppNumber, '91') ? substr($whatsAppNumber, 2) : $whatsAppNumber) : '')
                    <tr>
                        @php($latestCall = $canViewCallDetails ? $record->callLogs->first() : null)
                        @php($businessName = $record->business_name ?: 'Unnamed business')
                        <td class="fw-semibold"><span title="{{ $businessName }}" style="display:inline-block;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle">{{ $businessName }}</span></td>
                        <td><code>{{ $record->business_code }}</code></td>
                        <td>{{ $record->contact_name ?: '—' }}</td>
                        <td>{{ $record->phone_number ?: '—' }}</td>
                        <td>{{ $record->business_number ?: '—' }}</td>
                        <td>@if($record->email)<a href="mailto:{{ $record->email }}" class="text-decoration-none" title="{{ $record->email }}" aria-label="Email {{ $record->email }}"><i class="bi bi-envelope-fill"></i></a>@else—@endif</td>
                        <td>
                            @if($canEditCalls)
                                @php($typeColors = \App\Models\Data::DATA_TYPE_COLORS)
                                @php($typeColor = $typeColors[$record->data_type] ?? '#64748b')
                                <form method="POST" action="{{ route('data.data-type.update', $record) }}" class="call-type-form d-flex align-items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select class="form-select form-select-sm" name="data_type" aria-label="Lead type for {{ $record->business_name }}" style="color: {{ $typeColor }}" required>
                                        @unless(array_key_exists($record->data_type, $typeColors))
                                            <option value="" selected disabled>Select a lead type</option>
                                        @endunless
                                        @foreach($typeColors as $type => $color)
                                            <option value="{{ $type }}" data-color="{{ $color }}" @selected($record->data_type === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                </form>
                            @else
                                {{ $record->data_type ?: '—' }}
                            @endif
                        </td>
                        <td>{{ $record->owner?->name ?? 'Unassigned' }}</td>
                        @if($canViewCallDetails)
                        <td>
                            @php($callDetailsFormId = 'call-details-'.$record->id)
                            <form id="{{ $callDetailsFormId }}" class="js-call-details-form" action="{{ $latestCall ? route('data.call-logs.details', $latestCall) : '' }}">
                                <textarea class="form-control form-control-sm" name="project_quotation" rows="2" maxlength="5000" placeholder="Project quotation" {{ $latestCall ? '' : 'disabled' }}>{{ $latestCall?->project_quotation }}</textarea>
                                <button class="btn btn-sm btn-outline-primary mt-1" type="submit" {{ $latestCall ? '' : 'disabled' }}>Save</button>
                                <div class="small mt-1" data-call-detail-message></div>
                            </form>
                            {{-- @unless($latestCall)<small class="text-secondary" data-call-detail-hint>Make a call to enable these fields.</small>@endunless --}}
                        </td>
                        <td><input class="form-control form-control-sm" style="min-width:130px" type="number" name="client_amount" form="{{ $callDetailsFormId }}" min="0" max="999999999999.99" step="0.01" placeholder="Client amount" value="{{ $latestCall?->client_amount }}" {{ $latestCall ? '' : 'disabled' }}></td>
                        @endif
                        <td>
                            <div class="d-flex flex-column align-items-end gap-1">
                            @if($phone)
                                <a class="btn btn-sm btn-success js-call-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" data-business-name="{{ $record->business_name }}" data-call-log-url="{{ route('data.call-logs.store', $record) }}" data-phone-number="{{ $phone }}"><i class="bi bi-telephone me-1"></i>Call</a>
                                @if($whatsAppNumber !== '')
                                    <a class="btn btn-sm btn-outline-success" href="https://api.whatsapp.com/send?phone={{ $whatsAppNumber }}" target="_blank" rel="noopener noreferrer" aria-label="Open WhatsApp chat with {{ $record->business_name }}" title="Open WhatsApp"><i class="bi bi-whatsapp"></i></a>
                                @endif
                            @endif
                            @if(auth()->user()->hasPermission('data'))
                                <button type="button" class="btn btn-sm btn-outline-secondary js-call-notes" data-bs-toggle="modal" data-bs-target="#call-notes-modal" data-business-name="{{ $record->business_name }}" data-store-url="{{ route('data.notes.store', $record) }}" data-notes="{{ $record->callNotes->map(fn ($note) => ['text' => $note->note, 'author' => $note->author?->name ?? 'Team member', 'created_at' => $note->created_at->format('M j, Y g:i A')])->toJson() }}"><i class="bi bi-journal-text me-1"></i>Notes ({{ $record->callNotes->count() }})</button>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('data.show', $record) }}"><i class="bi bi-eye me-1"></i>Details</a>
                            @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@empty
    <div class="crm-card p-5 text-center text-secondary">No assigned call records found.</div>
@endforelse

@if($canEditCalls)
    <div class="modal fade" id="call-notes-modal" tabindex="-1" aria-labelledby="call-notes-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title" id="call-notes-title">Call notes</h5><div class="small text-secondary" id="call-notes-business"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><div id="call-notes-list" class="d-grid gap-3 mb-3"></div><form id="call-notes-form"><label for="call-note-input" class="form-label">Add a note about this call</label><textarea id="call-note-input" name="note" class="form-control" rows="4" maxlength="5000" required></textarea><div class="d-flex justify-content-end mt-3"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1"></i>Add note</button></div></form><div class="alert alert-danger d-none mt-3" id="call-notes-error"></div></div>
        </div></div>
    </div>
@endif

<div class="crm-card p-3 mt-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div class="small text-secondary">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} records</div>
    {{ $records->onEachSide(1)->links('pagination::bootstrap-5') }}
</div>
@if($canEditCalls && $canRequestLeadShare)
    <div class="modal fade" id="lead-share-modal" tabindex="-1" aria-labelledby="lead-share-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title" id="lead-share-title">{{ auth()->user()->isTeamLeader() ? 'Transfer this lead' : 'Request approval to share' }}</h5><div class="small text-secondary" id="lead-share-business"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button></div>
            <div class="modal-body">
                @if($shareRecipients->isNotEmpty())
                    <label class="form-label" for="lead-share-recipient">{{ auth()->user()->isTeamLeader() ? 'Choose a recipient with the same or higher designation' : 'Choose a team leader' }}</label>
                    <select class="form-select" id="lead-share-recipient" required><option value="">Select a recipient</option>@foreach($shareRecipients as $recipient)<option value="{{ $recipient->id }}">{{ $recipient->name }}{{ $recipient->designationRecord?->name ? ' — '.$recipient->designationRecord->name : '' }}</option>@endforeach</select>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="lead-share-error"></div>
                @else
                    <p class="mb-0 text-secondary">There are no eligible recipients available for this lead.</p>
                @endif
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>@if($shareRecipients->isNotEmpty())<button type="button" class="btn btn-primary" id="lead-share-confirm">{{ auth()->user()->isTeamLeader() ? 'Transfer lead' : 'Request approval' }}</button>@endif</div>
        </div></div>
    </div>
    <script>
        const callsNotification = document.getElementById('calls-notification');
        function showCallsNotification(message, error = false) {
            callsNotification.textContent = message;
            callsNotification.className = `alert ${error ? 'alert-danger' : 'alert-success'}`;
        }
        const leadShareModalElement = document.getElementById('lead-share-modal');
        const leadShareModal = leadShareModalElement && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(leadShareModalElement) : null;
        let pendingQualifiedSelect = null;
        document.querySelectorAll('.call-type-select').forEach((select) => select.addEventListener('change', async () => {
            if (select.value === 'Qualified -Transfer Now' && select.dataset.currentValue !== select.value && leadShareModal && select.form.dataset.canShare === '1') {
                pendingQualifiedSelect = select;
                document.getElementById('lead-share-business').textContent = select.form.dataset.businessName;
                document.getElementById('lead-share-error')?.classList.add('d-none');
                const recipient = document.getElementById('lead-share-recipient');
                if (recipient) recipient.value = '';
                leadShareModal.show();
                return;
            }
            await saveCallLeadType(select);
        }));
        async function saveCallLeadType(select, shareRecipientId = null) {
            const previous = select.dataset.currentValue;
            const formData = new FormData(select.form);
            select.disabled = true;
            select.style.color = select.selectedOptions[0].dataset.color;
            try {
                const response = await fetch(select.form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat().join(' ') || 'Unable to update lead type.');
                select.dataset.currentValue = result.data_type;
                showCallsNotification(result.message);
                if (shareRecipientId) {
                    const shareResponse = await fetch(select.form.dataset.shareUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ recipient_user_id: shareRecipientId }),
                    });
                    const shareResult = await shareResponse.json();
                    if (!shareResponse.ok) throw new Error(Object.values(shareResult.errors || {}).flat().join(' ') || shareResult.message || 'Lead type was updated, but sharing failed.');
                    showCallsNotification(shareResult.message);
                }
            } catch (error) {
                if (select.dataset.currentValue === previous) {
                    select.value = previous;
                    select.style.color = select.selectedOptions[0]?.dataset.color || select.dataset.color;
                }
                showCallsNotification(error.message || 'Unable to update lead type.', true);
                if (shareRecipientId) throw error;
            } finally {
                select.disabled = false;
            }
        }
        document.getElementById('lead-share-confirm')?.addEventListener('click', async () => {
            const recipient = document.getElementById('lead-share-recipient');
            const error = document.getElementById('lead-share-error');
            if (!pendingQualifiedSelect || !recipient.value) {
                recipient?.focus();
                return;
            }
            const confirm = document.getElementById('lead-share-confirm');
            confirm.disabled = true;
            try {
                await saveCallLeadType(pendingQualifiedSelect, recipient.value);
                if (pendingQualifiedSelect.dataset.currentValue === 'Qualified -Transfer Now') leadShareModal.hide();
            } catch (shareError) {
                error.textContent = shareError.message;
                error.classList.remove('d-none');
            } finally {
                confirm.disabled = false;
                pendingQualifiedSelect = null;
            }
        });
        leadShareModalElement?.addEventListener('hidden.bs.modal', () => {
            if (pendingQualifiedSelect && pendingQualifiedSelect.dataset.currentValue !== pendingQualifiedSelect.value) {
                pendingQualifiedSelect.value = pendingQualifiedSelect.dataset.currentValue;
                pendingQualifiedSelect.style.color = pendingQualifiedSelect.selectedOptions[0]?.dataset.color || pendingQualifiedSelect.dataset.color;
            }
            pendingQualifiedSelect = null;
        });

        const notesModal = document.getElementById('call-notes-modal');
        if (notesModal) {
            let activeNotesUrl = null;
            const notesList = document.getElementById('call-notes-list');
            const notesForm = document.getElementById('call-notes-form');
            const notesInput = document.getElementById('call-note-input');
            const notesError = document.getElementById('call-notes-error');
            function renderNote(note) {
                const card = document.createElement('article');
                card.className = 'border rounded p-3';
                const meta = document.createElement('div');
                meta.className = 'small text-secondary mb-2';
                meta.textContent = `${note.author} · ${note.created_at}`;
                const text = document.createElement('div');
                text.style.whiteSpace = 'pre-wrap';
                text.textContent = note.text;
                card.append(meta, text);
                notesList.prepend(card);
            }
            document.querySelectorAll('.js-call-notes').forEach((button) => button.addEventListener('click', () => {
                document.getElementById('call-notes-business').textContent = button.dataset.businessName;
                activeNotesUrl = button.dataset.storeUrl;
                notesList.replaceChildren();
                const notes = JSON.parse(button.dataset.notes || '[]');
                if (!notes.length) {
                    const empty = document.createElement('p');
                    empty.className = 'text-secondary mb-0';
                    empty.textContent = 'No call notes yet.';
                    notesList.append(empty);
                }
                notes.slice().reverse().forEach(renderNote);
                notesForm.reset();
                notesError.classList.add('d-none');
            }));
            notesForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const submit = notesForm.querySelector('button[type="submit"]');
                submit.disabled = true;
                notesError.classList.add('d-none');
                try {
                    const response = await fetch(activeNotesUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ note: notesInput.value }),
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to save note.');
                    notesList.querySelector('p')?.remove();
                    renderNote(result.note);
                    notesForm.reset();
                } catch (error) {
                    notesError.textContent = error.message || 'Unable to save note.';
                    notesError.classList.remove('d-none');
                } finally {
                    submit.disabled = false;
                }
            });
        }
    </script>
@endif
@endsection
