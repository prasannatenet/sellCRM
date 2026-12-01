<div class="modal fade" id="call-quotation-modal" tabindex="-1" aria-labelledby="call-quotation-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="call-quotation-form">
            <div class="modal-header"><div><h5 class="modal-title" id="call-quotation-title">Call details</h5><div class="small text-secondary" id="call-quotation-business"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="small text-secondary">After the call, record the project quotation and the amount the client mentioned.</p>
                <div class="mb-3"><label class="form-label" for="call-project-quotation">Project quotation</label><textarea id="call-project-quotation" name="project_quotation" class="form-control" rows="3" maxlength="5000" placeholder="Project or service quoted to the client"></textarea></div>
                <div><label class="form-label" for="call-client-amount">Amount client said</label><input id="call-client-amount" name="client_amount" class="form-control" type="number" min="0" max="999999999999.99" step="0.01" placeholder="0.00"></div>
                <div class="alert alert-danger d-none mt-3 mb-0" id="call-quotation-error"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Skip for now</button><button type="submit" class="btn btn-primary">Save call details</button></div>
        </form>
    </div></div>
</div>
