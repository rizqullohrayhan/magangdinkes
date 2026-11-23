{{-- Satu modal untuk semua aksi setujui/tolak. Dibuka oleh tombol [data-decision] (lihat public/js/app.js). --}}
<div class="modal fade" id="decision-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('decisions.store') }}" aria-labelledby="dm-title">
        @csrf
        <input type="hidden" name="decision" id="dm-decision"><input type="hidden" name="subject" id="dm-subject">
        <div class="modal-header">
            <h3 class="modal-title fs-5" id="dm-title"></h3>
        </div>
        <div class="modal-body">
        <div id="dm-place" hidden>
            <p class="mb-2 text-secondary">Tentukan bidang penempatan.</p>
            <label class="form-check mb-2"><input class="form-check-input" type="radio" name="place_mode" value="same" id="dm-same"> Sesuai pilihan pemohon: <b id="dm-pil"></b> <span id="dm-pilinfo"></span></label>
            <label class="form-check mb-2"><input class="form-check-input" type="radio" name="place_mode" value="other" id="dm-other"> Tentukan bidang lain</label>
            <select class="form-select mb-3" name="placement" id="dm-field" aria-label="Bidang penempatan">
                @foreach (config('demo.fields') as $f)
                    <option value="{{ $f[0] }}" @disabled($f[1] - $f[2] <= 0) data-full="{{ $f[1] - $f[2] <= 0 ? 1 : 0 }}">{{ $f[0] }} (sisa {{ $f[1] - $f[2] }})</option>
                @endforeach
            </select>
        </div>
        <label class="form-label" for="dm-reason" id="dm-rl">Catatan</label>
        <textarea class="form-control" name="reason" id="dm-reason" rows="3"></textarea>
        <div class="text-danger small mt-1" id="dm-err" role="alert"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" id="dm-cancel">Batal</button>
            <button class="btn btn-primary" id="dm-ok">Setujui</button>
        </div>
        </form>
    </div>
</div>
