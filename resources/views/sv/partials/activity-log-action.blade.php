<form method="POST" action="{{ route('sv.activity-logs.decision', $log) }}" class="d-flex gap-2">
    @csrf
    <select name="decision" class="form-select form-select-sm" aria-label="Keputusan">
        <option value="approve">Setujui</option>
        <option value="reject">Tolak</option>
    </select>
    <input name="note" class="form-control form-control-sm" aria-label="Catatan pembina" placeholder="Catatan wajib jika ditolak">
    <button class="btn btn-primary btn-sm">Simpan</button>
</form>
