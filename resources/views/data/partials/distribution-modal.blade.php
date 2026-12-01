<div class="modal-header">
    <div>
        <h5 class="modal-title" id="data-distribution-modal-title">Distribute Data</h5>
        <div class="small text-secondary">{{ $scopeLabel }}</div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="data-distribution-form-content">
        @include('data.partials.distribution-form')
    </div>
</div>
