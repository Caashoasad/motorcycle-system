{{-- One shared "reject with reason" dialog; buttons pass the form URL and name via data attributes. --}}
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="rejectForm">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="rejectModalTitle">Reject <span data-reject-name></span>?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="reject-reason" class="form-label fw-medium">Reason <span class="text-body-secondary fw-normal">(sent to the applicant)</span></label>
                <textarea id="reject-reason" name="reason" rows="3" maxlength="500" class="form-control"
                          placeholder="e.g. Licence number could not be verified"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i> Reject</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
    <script>
        document.getElementById('rejectModal').addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            document.getElementById('rejectForm').action = btn.dataset.action;
            this.querySelector('[data-reject-name]').textContent = btn.dataset.name;
            document.getElementById('reject-reason').value = '';
        });
    </script>
@endpush
