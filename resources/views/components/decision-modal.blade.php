{{--
    Renders a shared Bootstrap decision form with CSRF, decision and note fields. JavaScript
    configures the endpoint, method override, reason requirements and optional bulk selection from
    triggering controls. No props or slots.
--}}<div class="modal fade" id="decision-modal" tabindex="-1" aria-labelledby="dm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" aria-labelledby="dm-title" data-disable-on-submit>
            @csrf
            <div data-bulk-selection></div>
            <input type="hidden" name="decision" id="dm-decision">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="dm-title"></h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="dm-reason" id="dm-reason-label">Catatan</label>
                <textarea class="form-control" name="note" id="dm-reason" rows="3" aria-describedby="dm-error"></textarea>
                <div class="text-danger small mt-1" id="dm-error" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="dm-submit">Simpan keputusan</button>
            </div>
        </form>
    </div>
</div>
