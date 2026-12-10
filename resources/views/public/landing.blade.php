@extends('layouts.public')
@section('title', 'Beranda')
@section('content')
    @php
        $benefitGroups = [
            [
                'Bagi Mahasiswa',
                '🎓',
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
                '🏥',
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
                '🏫',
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
    <section class="landing-hero" id="beranda">
        <div class="landing-hero-decoration landing-hero-decoration-one" aria-hidden="true"></div>
        <div class="landing-hero-decoration landing-hero-decoration-two" aria-hidden="true"></div>
        <div class="container landing-hero-inner">
            <div class="landing-hero-copy">
                <div class="landing-hero-eyebrow">Dinas Kesehatan Provinsi Jawa Timur</div>
                <h1>Selamat Datang di<br><span>SIMAGANG</span><br>Dinas Kesehatan Provinsi Jawa Timur</h1>
                <p>Platform terpadu untuk pengajuan magang dan PKL, pemantauan aktivitas, hingga penerbitan sertifikat.</p>
                <div class="landing-hero-actions">
                    <a class="btn landing-hero-primary" href="{{ route('apply') }}">Ajukan Magang</a>
                    <a class="btn landing-hero-secondary" href="#manfaat">Pelajari Selengkapnya</a>
                </div>
            </div>
            <aside class="landing-hero-panel" aria-label="Informasi program magang">
                <div class="landing-panel-label"><span aria-hidden="true"></span> PLATFORM MAGANG &amp; PKL</div>
                <h2>Belajar, berkontribusi, berkembang.</h2>
                <p>Ikuti proses magang yang terarah bersama Dinas Kesehatan Provinsi Jawa Timur.</p>
                <div class="landing-panel-stats">
                    <div><strong>{{ $activeInterns }}</strong><span>Peserta aktif</span></div>
                    <div><strong>{{ $issuedCertificates }}</strong><span>Sertifikat terbit</span></div>
                </div>
                <div class="landing-panel-footer">Proses terintegrasi dari pengajuan hingga sertifikat</div>
            </aside>
        </div>
    </section>
    <div class="container benefit-section py-5" id="manfaat">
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
                            <span class="benefit-icon" aria-hidden="true">{{ $group[1] }}</span>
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
    <div class="container py-5" id="fitur">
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
    <div class="container py-5" id="alur">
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
    <div class="container py-5" id="kuota">
        <div class="row row-cols-1 row-cols-md-2 g-3 landing-info-grid">
            <div class="card landing-quota-card">
                <header class="landing-info-card-heading">
                    <span class="landing-info-card-icon" aria-hidden="true">▦</span>
                    <div>
                        <div class="eyebrow">Kuota Magang</div>
                        <h3>Bidang &amp; Kuota Tersedia</h3>
                    </div>
                </header>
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
            <article class="card landing-requirements-card">
                <header class="landing-info-card-heading">
                    <span class="landing-info-card-icon" aria-hidden="true">✓</span>
                    <div>
                        <div class="eyebrow">Persiapan Peserta</div>
                        <h3>Syarat Pendaftaran</h3>
                    </div>
                </header>
                <p class="landing-requirements-intro">Siapkan empat hal berikut agar pengajuan magang berjalan lancar.</p>
                <ul class="landing-requirements-list">
                    <li><span class="landing-requirement-check" aria-hidden="true">✓</span>Mahasiswa/siswa aktif dari institusi terdaftar</li>
                    <li><span class="landing-requirement-check" aria-hidden="true">✓</span>Surat pengantar resmi (PDF)</li>
                    <li><span class="landing-requirement-check" aria-hidden="true">✓</span>Periode minimal 1 bulan</li>
                    <li><span class="landing-requirement-check" aria-hidden="true">✓</span>Bersedia mengikuti aturan presensi dan logbook</li>
                </ul>
                <a class="landing-requirements-link" href="{{ route('apply') }}">
                    Mulai pengajuan
                    <span class="landing-requirements-arrow" aria-hidden="true">→</span>
                </a>
            </article>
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
        <div class="container">
            <div class="foot-main">
                <div class="foot-brand">
                    <span class="foot-brand-mark" aria-hidden="true">S</span>
                    <div>
                        <a class="foot-brand-title" href="{{ route('landing') }}">SIMAGANG</a>
                        <p>Sistem Manajemen Magang / PKL Dinas Kesehatan Provinsi Jawa Timur.</p>
                    </div>
                </div>
                <nav class="foot-links" aria-label="Navigasi footer">
                    <h4>Navigasi</h4>
                    <a href="{{ route('apply') }}">Ajukan Magang</a>
                    <a href="{{ route('status') }}">Cek Status</a>
                    <a href="{{ route('verify') }}">Verifikasi Sertifikat</a>
                </nav>
                <div class="foot-links">
                    <h4>Akun</h4>
                    <a href="{{ route('login') }}">Masuk</a>
                </div>
            </div>
            <div class="foot-bottom">
                <span>Dinas Kesehatan Provinsi Jawa Timur. Jatim © {{ date('Y') }}. All Rights Reserved</span>
                <a href="#beranda">Kembali ke atas <span aria-hidden="true">↑</span></a>
            </div>
        </div>
    </footer>
@endsection
