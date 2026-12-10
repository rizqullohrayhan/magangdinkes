@extends('layouts.public')
@section('title', 'Beranda')
@push('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
@endpush
@section('content')
    @php
        $benefitGroups = [
            [
                'Bagi Mahasiswa',
                'fa-solid fa-graduation-cap',
                'Memperoleh pengalaman dan bekal kompetensi untuk memasuki dunia kerja.',
                [
                    'Pengalaman kerja nyata di lingkungan instansi pemerintah, khususnya sektor kesehatan.',
                    'Peningkatan kompetensi teknis dan soft skills, seperti komunikasi, kerja tim, dan etika kerja.',
                    'Pemahaman tentang sistem kerja birokrasi dan pelayanan publik.',
                    'Penambahan portofolio dan kesiapan memasuki dunia kerja.',
                    'Bimbingan langsung dari praktisi di lapangan.',
                ],
            ],
            [
                'Bagi Dinas Kesehatan',
                'fa-solid fa-hospital',
                'Mendukung pelaksanaan program kerja sekaligus pengembangan institusi.',
                [
                    'Dukungan tenaga tambahan dalam pelaksanaan kegiatan dan program kerja.',
                    'Peningkatan kinerja unit kerja melalui kontribusi ide dan inovasi mahasiswa.',
                    'Sarana berbagi pengetahuan dan pengalaman kepada calon tenaga kesehatan.',
                    'Penguatan citra institusi sebagai tempat pembelajaran dan pengembangan SDM.',
                    'Pembentukan jaringan kerja sama dengan perguruan tinggi.',
                ],
            ],
            [
                'Bagi Perguruan Tinggi',
                'fa-solid fa-school',
                'Memperkuat keterkaitan pendidikan dengan kebutuhan dunia kerja.',
                [
                    'Dukungan pencapaian kurikulum berbasis praktik serta link and match dengan dunia kerja.',
                    'Perluasan jejaring kerja sama dengan instansi pemerintah.',
                    'Umpan balik mengenai kompetensi mahasiswa dari dunia kerja.',
                    'Peningkatan kualitas lulusan agar lebih siap kerja dan kompetitif.',
                    'Implementasi Tri Dharma Perguruan Tinggi, khususnya pendidikan dan pengabdian.',
                ],
            ],
        ];
        $features = [['📍', 'Presensi Berbasis Lokasi', 'Foto, lokasi, dan waktu server dengan radius per lokasi.', 'primary'], ['📝', 'Log Aktivitas Harian', 'Catat kegiatan dan '.__('terms.supervisor_lower').' memvalidasinya.', 'success'], ['📌', 'Project & Tugas', 'Papan kanban bersama '.__('terms.supervisor_lower').'.', 'info'], ['📄', 'Laporan Akhir', 'Unggah, riwayat versi, catatan revisi.', 'warning'], ['⭐', 'Penilaian Berbobot', 'Komponen nilai transparan, bisa dikunci.', 'primary'], ['🎓', 'Sertifikat dengan QR', 'PDF resmi dengan QR verifikasi publik.', 'success']];
        $steps = [
            ['Pengajuan',       'Isi form dan unggah surat pengantar.'],
            ['Verifikasi SDMK', 'SDMK memeriksa berkas dan ketersediaan kuota.'],
            ['Penempatan',      'Ditempatkan di sub-bidang dengan '.__('terms.supervisor_lower').' dan lokasi presensi.'],
            ['Magang Berjalan', 'Presensi, log aktivitas, dan pengerjaan tugas harian.'],
            ['Laporan Akhir',   'Unggah laporan; revisi bila diminta '.__('terms.supervisor_lower').'.'],
            ['Penilaian',       __('terms.supervisor').' menilai berdasarkan komponen berbobot.'],
            ['Sertifikat',      'Disetujui pimpinan, diunduh dengan QR verifikasi.'],
        ];
    @endphp
    <div class="container">
        <section class="hero2">
            <div>
                <div class="eyebrow">Dinas Kesehatan Provinsi Jawa Timur</div>
                <h1>Manajemen Magang &amp; PKL <em>Lebih Tertib dan Transparan</em></h1>
                <p>Ajukan magang, presensi, catat aktivitas, kerjakan tugas, hingga terima sertifikat dalam satu platform.
                </p>
                <a class="btn btn-primary" href="{{ route('apply') }}">Ajukan Magang ›</a> <a class="btn btn-outline-secondary"
                    href="{{ route('status') }}">Cek Status</a>
            </div>
            <div class="illus">
                <div class="float" style="top:14px;left:14px"><b>{{ $activeInterns }}</b>Peserta aktif</div>
                <div class="float" style="bottom:14px;right:14px"><b>{{ $issuedCertificates }}</b>Sertifikat terbit</div>
            </div>
        </section>
    </div>
    <div class="container benefit-section py-5">
        <div class="benefit-heading">
            <div class="eyebrow">Manfaat</div>
            <h2>Manfaat Magang bagi Semua Pihak</h2>
            <p>Program magang memberikan dampak positif yang saling mendukung bagi peserta, instansi, dan institusi pendidikan.</p>
        </div>
        <div class="row row-cols-1 row-cols-lg-3 g-4 mt-3">
            @foreach ($benefitGroups as $group)
                <div class="col">
                    <article class="card benefit-card h-100">
                        <header class="benefit-card-header">
                            <span class="benefit-icon" aria-hidden="true">
                                <i class="{{ $group[1] }}"></i>
                            </span>
                            <h3>{{ $group[0] }}</h3>
                        </header>
                        <p class="benefit-summary">{{ $group[2] }}</p>
                        <ul class="benefit-list">
                            @foreach ($group[3] as $benefit)
                                <li>{{ $benefit }}</li>
                            @endforeach
                        </ul>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
    <div class="container py-5">
        <div class="eyebrow">Fitur</div>
        <h2>Semua Kebutuhan Magang</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mt-3">@foreach ($features as $f)
            <div class="card">
                <div class="ic bg-{{ $f[3] }}-subtle {{ $f[3] === 'warning' ? 'text-warning-emphasis' : 'text-' . $f[3] }}">{{ $f[0] }}</div>
                <h3 style="margin-top:10px">{{ $f[1] }}</h3>
                <p style="color:var(--muted);margin:0">{{ $f[2] }}</p>
        </div>@endforeach
        </div>
    </div>
    <div class="container py-5">
        <div class="card dark p-4 p-lg-5">
            <div class="eyebrow" style="color:var(--lime)">Alur</div>
            <h2 class="text-white mb-4">Langkah Magang</h2>

            <ol class="flow">
                @foreach ($steps as $i => $s)
                    <li class="flow-item">
                        <span class="flow-num" aria-hidden="true">{{ $i + 1 }}</span>
                        <div>
                            <h3>{{ $s[0] }}</h3>
                            <p>{{ $s[1] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
    <div class="container py-5">
        <div class="row row-cols-1 row-cols-md-2 g-3">
            <div class="card">
                <h3>Bidang &amp; Kuota Tersedia</h3>
                <style>
                    .quota-scroll {
                        max-height: min(60vh, 30rem); /* maksimal 60% tinggi layar atau 30rem */
                        scrollbar-gutter: stable;     /* mencegah konten bergeser saat scrollbar muncul */
                    }
                </style>
                <div class="quota-scroll overflow-y-auto pe-2">
                    @forelse ($fields as $division => $options)
                        <h4 class="h6 mt-3">{{ $division }}</h4>
                        @foreach ($options as $option)
                            <div style="margin:10px 0">
                                <div style="display:flex;justify-content:space-between">
                                    <span>{{ $option['name'] }}</span>
                                    <b>{{ $option['remaining'] > 0 ? 'Sisa '.$option['remaining'] : ($option['has_quota'] ? 'Kuota penuh' : 'Belum tersedia') }}</b>
                                </div>
                                @if ($option['has_quota'])
                                    <div class="progress" role="progressbar" aria-label="Kuota {{ $option['name'] }}" aria-valuenow="{{ $option['filled'] }}" aria-valuemin="0" aria-valuemax="{{ $option['quota'] }}">
                                        <div class="progress-bar bg-success" style="width:{{ $option['quota'] > 0 ? min(100, $option['filled'] / $option['quota'] * 100) : 100 }}%"></div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @empty
                        <p>Kuota sub-bidang belum tersedia.</p>
                    @endforelse
                </div>
            </div>
            <div class="card">
                <h3>Syarat Pendaftaran</h3>
                <ul style="line-height:2;color:var(--muted)">
                    <li>Mahasiswa/siswa aktif dari institusi terdaftar</li>
                    <li>Surat pengantar resmi (PDF)</li>
                    <li>Periode minimal 1 bulan</li>
                    <li>Bersedia mengikuti aturan presensi dan logbook</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="cta">
            <h2>Siap Magang di Dinkes Jatim?</h2>
            <p>Ajukan sekarang dan pantau statusnya kapan saja.</p><a class="btn btn-success" href="{{ route('apply') }}">Ajukan
                Magang</a>
        </div>
    </div>
@endsection
@section('footer')
    <footer class="foot">
        <div class="container row row-cols-1 row-cols-md-3 g-3">
            <div>
                <b style="color:var(--ink)">SIMAGANG</b>
                <p>Sistem Manajemen Magang / PKL Dinas Kesehatan Provinsi Jawa Timur.</p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <a href="{{ route('apply') }}">Ajukan Magang</a>
                <a href="{{ route('status') }}">Cek Status</a>
                <a href="{{ route('verify') }}">Verifikasi Sertifikat</a>
            </div>
            <div>
                <h4>Akun</h4>
                <a href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
        <div class="container mt-3 small">Dinas Kesehatan Provinsi Jawa Timur. Jatim © {{ date('Y') }}. All Rights Reserved
        </div>
    </footer>
@endsection
