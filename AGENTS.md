<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## SIMAGANG: konteks proyek (aturan khusus proyek ini)
Bila ada aturan di bagian lain berkas ini yang bertentangan dengan bagian ini, ikuti bagian ini.

Kamu adalah engineer Laravel senior. Kita membangun backend aplikasi web 'Manajemen Magang / PKL' (SIMAGANG) untuk Dinas Kesehatan Provinsi Jawa Timur. Kerjakan langsung dengan asumsi yang masuk akal, catat asumsi di akhir tiap tahap, dan jangan bertanya kecuali benar-benar buntu.

STACK: Laravel (ikuti versi proyek), PHP 8.2+, MySQL, Blade + Bootstrap 5, antarmuka Bahasa Indonesia, timezone Asia/Jakarta, locale id. Nama tabel, kolom, class, dan komentar kode memakai bahasa Inggris; teks yang tampil ke pengguna dan pesan validasi memakai Bahasa Indonesia (lang/id).

SUMBER KEBENARAN: migration di database/migrations dan enum di app/Enums (namespace App\Enums) yang sudah saya buat. Aturan:
- Jangan mengubah migration yang ada. Bila perlu perubahan skema, buat migration baru dengan nama jelas dan jelaskan alasannya di laporan.
- Jangan mengganti nama atau nilai case enum yang ada (termasuk typo AttendaceStatus). Boleh menambah method label() dan color() yang belum ada, dengan label Bahasa Indonesia, tanpa mengubah case atau value.
- Kolom status bertipe string di migration harus di-cast ke backed enum di model.

PERAN (users.role): hr_admin (SDMK), supervisor (pembina lapangan), intern (peserta), executive (pimpinan). Istilah UI 'bidang' = tabel divisions, 'sub-bidang' = subdivisions (kuota per periode ada di subdivision_quotas).

ARSITEKTUR: controller tipis; validasi di FormRequest; otorisasi dengan Policy + middleware role; logika bisnis di Service/Action class dan dibungkus DB::transaction; eager loading untuk mencegah N+1. Route diberi nama (pola hr.*, sv.*, in.*, ex.*) dengan prefix URL /sdmk, /pembina, /peserta, /pimpinan. Gunakan template Blade dari tahap UI sebelumnya (layouts/app, partials sidebar dan topbar, components badge, stat-card, data-table, decision-modal, captcha) dan jangan membuat desain baru. Badge status memetakan color() enum: primary = biru (diajukan), success = hijau, warning = kuning, danger = merah, secondary = abu.

KEAMANAN DAN PRIVASI: file unggahan (foto presensi, surat pengantar, lampiran izin, laporan, sertifikat) disimpan di disk private dan hanya diunduh lewat controller yang terotorisasi; validasi mime dan ukuran; password di-hash; throttle pada login, cek status, dan verifikasi sertifikat; waktu presensi selalu dari server; perubahan data penting masuk audit_logs.

KUALITAS: setiap tahap menyertakan factory/seeder yang diperlukan dan feature test (ikuti framework test proyek, Pest atau PHPUnit) untuk aturan bisnis utama dan otorisasi per peran. Jalankan php artisan migrate:fresh --seed dan seluruh test sebelum melapor.

FORMAT LAPORAN tiap tahap: (1) daftar file yang dibuat atau diubah, (2) cara mencoba (akun demo dan URL), (3) hasil test, (4) asumsi dan hal yang perlu keputusan saya. Setelah itu BERHENTI dan tunggu perintah tahap berikutnya.