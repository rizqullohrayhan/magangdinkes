@if ($a->check_in_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'in']) }}">Foto masuk</a>
@endif
@if ($a->check_out_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'out']) }}">Foto pulang</a>
@endif
<form method="POST" action="{{ route('sv.approvals.attendance', $a) }}" class="d-flex gap-2 mt-2">
    @csrf
    <select name="decision" class="form-select form-select-sm" aria-label="Keputusan">
        <option value="approve">Setujui</option>
        <option value="reject">Tolak</option>
    </select>
    <input name="note" class="form-control form-control-sm" aria-label="Catatan" placeholder="Alasan wajib jika ditolak">
    <button class="btn btn-primary btn-sm">Simpan</button>
</form>
