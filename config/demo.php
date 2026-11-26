<?php

// Data dummy tahap prototype. Ganti dengan query Eloquent saat integrasi (tabel: fields, interns, placements, dst.).
return [
    'roles' => [
        'hr_admin' => ['SDMK (hr_admin)', 'hr.dashboard', 'Sari Wulandari, S.KM'],
        'supervisor' => ['Pembina (supervisor)', 'sv.dashboard', 'dr. Hendra Prasetyo'],
        'intern' => ['Peserta (intern)', 'in.dashboard', 'Rayhan Pratama'],
        'executive' => ['Pimpinan (executive)', 'ex.dashboard', 'Dr. Arief Santoso, M.Kes']
    ],
    'accounts' => [
        'hr_admin' => 'sdmk@dinkes.test',
        'supervisor' => 'pembina@dinkes.test',
        'intern' => 'peserta@dinkes.test',
        'executive' => 'pimpinan@dinkes.test',
    ],
    'fields' => [
        ['Sekretariat', 10, 8],
        ['Pelayanan Kesehatan', 12, 9],
        ['Kesehatan Masyarakat', 8, 8],
        ['Pencegahan & Pengendalian Penyakit', 14, 10],
        ['Sumber Daya Kesehatan', 8, 5],
        ['Data & Informasi', 4, 2],
        ['Promosi Kesehatan', 4, 0]
    ],
    'stats' => [
        'hr_admin' => [
            ['🏢', 'Kuota vs Terisi', '42 / 60', '7 bidang', 'blue'],
            ['📥', 'Pengajuan Menunggu', '9', 'perlu verifikasi', 'orange'],
            ['👥', 'Peserta Aktif', '38', 'periode berjalan', 'green'],
            ['🎓', 'Sertifikat Terbit', '124', 'tahun ini', 'purple']
        ],
        'supervisor' => [
            ['👥', 'Peserta Bimbingan', '6', 'aktif', 'blue'],
            ['✅', 'Perlu Persetujuan', '4', 'presensi & izin', 'orange'],
            ['📝', 'Log Menunggu', '11', 'validasi', 'purple'],
            ['📌', 'Tugas Review', '3', 'menunggu cek', 'green']
        ],
        'intern' => [
            ['📅', 'Kehadiran', '92%', '23 dari 25 hari', 'green'],
            ['⏱️', 'Jam Masuk', '07:52', 'hari ini', 'blue'],
            ['📝', 'Log Bulan Ini', '18', '3 menunggu validasi', 'purple'],
            ['📌', 'Tugas Terdekat', '2', 'jatuh tempo minggu ini', 'orange']
        ],
        'executive' => [
            ['🎓', 'Menunggu Persetujuan', '5', 'sertifikat', 'orange'],
            ['✅', 'Disetujui Bulan Ini', '18', 'sertifikat', 'green'],
            ['👥', 'Peserta Aktif', '38', '7 bidang', 'blue'],
            ['📈', 'Rata-rata Kehadiran', '91%', 'periode berjalan', 'purple']
        ]
    ],
    'hero' => [
        'hr_admin' => ['Panel SDMK', 'Kelola Magang ', 'Dinkes Jatim', 'Verifikasi pengajuan, atur penempatan, dan pantau kuota bidang.'],
        'supervisor' => ['Panel Pembina', 'Bimbing Peserta ', 'Lebih Terarah', 'Validasi presensi dan log, kelola project, lalu beri penilaian.'],
        'intern' => ['Panel Peserta', 'Selamat Datang, ', 'Rayhan', 'Lakukan presensi, catat aktivitas, dan pantau tugas magang Anda.'],
        'executive' => ['Panel Pimpinan', 'Ringkasan ', 'Magang', 'Pantau ringkasan program dan setujui sertifikat peserta.']
    ]
];
