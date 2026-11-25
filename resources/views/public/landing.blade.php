@extends('layouts.public')
@section('title', 'Beranda')
@section('content')
    @php
        $fields = config('demo.fields');
        $features = [['📍', 'Presensi Berbasis Lokasi', 'Foto, lokasi, dan waktu server dengan radius per lokasi.', 'primary'], ['📝', 'Log Aktivitas Harian', 'Catat kegiatan dan pembina memvalidasinya.', 'success'], ['📌', 'Project & Tugas', 'Papan kanban bersama pembina.', 'info'], ['📄', 'Laporan Akhir', 'Unggah, riwayat versi, catatan revisi.', 'warning'], ['⭐', 'Penilaian Berbobot', 'Komponen nilai transparan, bisa dikunci.', 'primary'], ['🎓', 'Sertifikat dengan QR', 'PDF resmi dengan QR verifikasi publik.', 'success']];
        $steps = ['Pengajuan', 'Verifikasi SDMK', 'Penempatan', 'Magang Berjalan', 'Laporan Akhir', 'Penilaian', 'Sertifikat'];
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
                <div class="float" style="top:14px;left:14px"><b>38</b>Peserta aktif</div>
                <div class="float" style="bottom:14px;right:14px"><b>124</b>Sertifikat terbit</div>
            </div>
        </section>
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
        <div class="card dark" style="padding:30px">
            <div class="eyebrow" style="color:var(--lime)">Alur</div>
            <h2 style="color:#fff;margin:4px 0 16px">Langkah Magang</h2>
            <div class="row g-2">
                @foreach ($steps as $i => $s)
                <div class="col-1 col-sm-2 col-lg-4">
                    <div class="step" style="background:rgba(255,255,255,.12); border-radius:12px; padding:12px;">
                        <span class="num" style="background:var(--lime);color:var(--lime-ink)">{{ $i + 1 }}</span>
                        <b>{{ $s }}</b>
                    </div>
                </div>
            @endforeach
            </div>
        </div>
    </div>
    <div class="container py-5">
        <div class="row row-cols-1 row-cols-md-2 g-3">
            <div class="card">
                <h3>Bidang &amp; Kuota Tersedia</h3>@foreach ($fields as $f)
                    <div style="margin:10px 0">
                        <div style="display:flex;justify-content:space-between">
                            <span>{{ $f[0] }}</span><b>{{ $f[2] }}/{{ $f[1] }}</b></div>
                        <div class="progress" role="progressbar" aria-label="Kuota {{ $f[0] }}" aria-valuenow="{{ $f[2] }}" aria-valuemin="0" aria-valuemax="{{ $f[1] }}">
                            <div class="progress-bar bg-success" style="width:{{ $f[2] / $f[1] * 100 }}%"></div>
                        </div>
                </div>@endforeach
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
            <div><b style="color:var(--ink)">SIMAGANG</b>
                <p>Sistem Manajemen Magang / PKL Dinas Kesehatan Provinsi Jawa Timur.</p>
            </div>
            <div>
                <h4>Navigasi</h4><a href="{{ route('apply') }}">Ajukan Magang</a><a href="{{ route('status') }}">Cek
                    Status</a><a href="{{ route('verify') }}">Verifikasi Sertifikat</a>
            </div>
            <div>
                <h4>Akun</h4><a href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
        <div class="container mt-3 small">© {{ date('Y') }} Dinas Kesehatan Provinsi Jawa Timur.
        </div>
    </footer>
@endsection