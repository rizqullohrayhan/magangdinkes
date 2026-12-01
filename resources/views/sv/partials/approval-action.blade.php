<form method="POST" action="{{ $route }}" class="d-flex gap-2 align-items-center">
    @csrf
    <select name="decision" class="form-select form-select-sm" aria-label="Keputusan">
        <option value="approve">Setujui</option>
        <option value="reject">Tolak</option>
    </select>
    <input name="note" class="form-control form-control-sm" aria-label="Catatan atau alasan" placeholder="Alasan wajib jika ditolak">
    <button class="btn btn-primary btn-sm">Simpan</button>
</form>
