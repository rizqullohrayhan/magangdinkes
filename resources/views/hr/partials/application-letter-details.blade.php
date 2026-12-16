<div class="card p-3 mb-3">
    <div>
        <x-badge :status="$application->status" />
    </div>
    <dl class="row mt-3 mb-0">
        <dt class="col-sm-4">Nomor surat</dt>
        <dd class="col-sm-8">{{ $application->cover_letter_number ?? '-' }}</dd>
        <dt class="col-sm-4">Tanggal surat</dt>
        <dd class="col-sm-8">{{ $application->cover_letter_date?->format('d/m/Y') ?? '-' }}</dd>
        <dt class="col-sm-4">Jabatan penanda tangan</dt>
        <dd class="col-sm-8">{{ $application->cover_letter_signer_position ?? '-' }}</dd>
        <dt class="col-sm-4">Lokasi surat</dt>
        <dd class="col-sm-8">{{ $application->cover_letter_place ?? '-' }}</dd>
        <dt class="col-sm-4">Sub-bidang pilihan</dt>
        <dd class="col-sm-8">{{ $application->preferredSubdivision?->name ?? '-' }}</dd>
    </dl>
    <div>
        <a href="{{ route('hr.applications.cover-letter', $application) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
            Lihat surat pengantar
        </a>
    </div>
</div>
