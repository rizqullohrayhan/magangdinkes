<?php

// Sidebar entries are keyed by users.role. Each entry is a [label, route] pair or a [label, child entries] group.
return ['hr_admin' => [
    ['Beranda', 'hr.dashboard'],
    ['Pengajuan', [
        ['Verifikasi Pengajuan', 'hr.applications'],
        ['Penempatan', 'hr.placements'],
        ['Surat Penerimaan', 'hr.acceptance-letters.index']
    ]],
    ['Master Data', [
        ['Bidang', 'hr.master.divisions.index'],
        ['Sub-bidang', 'hr.master.subdivisions.index'],
        ['Kuota Sub-bidang', 'hr.master.quotas.index'],
        ['Institusi', 'hr.master.institutions.index'],
        ['terms.supervisor', 'hr.master.supervisors.index'],
        ['Lokasi Presensi', 'hr.master.locations.index'],
        ['Komponen Nilai', 'hr.master.grade-components.index'],
        ['Renstra', 'hr.master.renstra.index']
    ]],
    ['Rekap & Laporan', [
        ['Rekap Kehadiran', 'hr.attendance-report'],
        ['Pengajuan Sertifikat', 'hr.certificate-requests']
    ]],
    ['Pengaturan', [
        ['Pengaturan Umum', 'hr.settings'],
        ['Template Surat', 'hr.letter-templates.index'],
        ['Audit Log', 'hr.audit-logs'],
        ['Penilaian Terkunci', 'hr.evaluations']
    ]]
], 'supervisor' => [
    ['Beranda', 'sv.dashboard'],
    ['Peserta Bimbingan', [['Daftar Peserta', 'sv.interns']]],
    ['Persetujuan', [
        ['Presensi di Luar Radius', 'sv.approvals.outside-radius'],
        ['Koreksi Presensi', 'sv.approvals.corrections'],
        ['Izin / Sakit', 'sv.approvals.leaves']
    ]],
    ['Log Aktivitas', [['Validasi Log', 'sv.activity-logs']]],
    ['Laporan Akhir', [['Tinjau Laporan Peserta', 'sv.final-reports']]],
    ['Project & Tugas', [
        ['Project', 'sv.projects'],
        ['Papan Tugas', 'sv.board']
    ]],
    ['Penilaian', [['Form Penilaian', 'sv.evaluations']]]
], 'intern' => [
    ['Beranda', 'in.dashboard'],
    ['Presensi', [
        ['Presensi Hari Ini', 'in.attendance'],
        ['Izin / Sakit', 'in.leaves'],
        ['Koreksi Presensi', 'in.corrections']
    ]],
    ['Log Aktivitas', [['Log Harian', 'in.activity-logs']]],
    ['Tugas Saya', [['Papan Tugas', 'in.tasks']]],
    ['Laporan Akhir', [['Unggah Laporan', 'in.final-report']]],
    ['Sertifikat', [['Sertifikat Saya', 'in.certificate']]]
], 'executive' => [
    ['Beranda', 'ex.dashboard'],
    ['Daftar Sertifikat', 'ex.certificate-register']
]];
