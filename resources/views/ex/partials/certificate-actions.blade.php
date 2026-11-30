@if ($certificate->status->value === 'requested')
<form method="post" action="{{ route('ex.certificates.decide', $certificate) }}" class="d-flex gap-2">@csrf<button name="decision" value="approve" class="btn btn-sm btn-success">Setujui &amp; terbitkan</button><input name="rejection_reason" aria-label="Alasan penolakan" placeholder="Alasan wajib jika menolak"><button name="decision" value="reject" class="btn btn-sm btn-danger">Tolak</button></form>
@endif
