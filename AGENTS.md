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

Setiap class dan method baru atau yang diubah wajib punya docblock sesuai aturan dokumentasi (ringkasan APA/MENGAPA, aturan bisnis, efek samping, @param/@return/@throws). Komentar diperbarui bersama perubahan kode.

FORMAT LAPORAN tiap tahap: (1) daftar file yang dibuat atau diubah, (2) cara mencoba (akun demo dan URL), (3) hasil test, (4) asumsi dan hal yang perlu keputusan saya. Setelah itu BERHENTI dan tunggu perintah tahap berikutnya.

ATURAN ALUR KERJA BERTAHAP (berlaku untuk semua tugas yang dibagi menjadi tahap):

1. Kerjakan HANYA satu tahap per perintah. Tahap dianggap selesai bila semua butir tahap itu dikerjakan, php artisan test dijalankan, dan perubahan di-commit ke Git dengan pesan '<Nama tahap> selesai'.
2. Setelah tahap selesai, kamu WAJIB BERHENTI. Dilarang mulai mengerjakan, merencanakan secara rinci, atau mengubah file untuk tahap berikutnya, walaupun terlihat mudah atau sudah jelas.
3. Laporan akhir tahap memuat: (a) ringkasan apa yang dikerjakan, (b) daftar file dibuat/diubah, (c) cara mencoba (akun demo dan URL), (d) hasil test (bedakan 'gagal sebelumnya' dan 'gagal baru'), (e) asumsi dan keputusan yang perlu saya ambil, (f) satu baris terakhir persis: 'Menunggu perintah: lanjut ke <nama tahap berikutnya>'.
4. Catat kemajuan di docs/progress.md (buat bila belum ada): daftar semua tahap dengan status (belum, sedang, selesai), tanggal, dan hash commit. Perbarui di akhir tiap tahap.
5. Lanjut ke tahap berikutnya HANYA bila pesan saya berisi kata 'lanjut' (atau 'lanjutkan'). Pesan lain, termasuk pertanyaan, komentar, atau permintaan perbaikan, BUKAN izin untuk lanjut: jawab atau perbaiki saja di tahap yang sama, lalu berhenti lagi.
6. Saat saya mengirim 'lanjut': baca docs/progress.md dan git log untuk memastikan tahap sebelumnya benar-benar selesai, jalankan php artisan test, lalu kerjakan tahap berikutnya. Bila tahap sebelumnya belum selesai atau test baru gagal, jangan lanjut: jelaskan dan tanyakan.
7. Bila saya mengirim 'lanjut' tetapi tidak ada tahap berikutnya, katakan bahwa seluruh tahap sudah selesai dan tampilkan ringkasan docs/progress.md.
8. Bila ada hambatan di tengah tahap (informasi kurang, konflik aturan, test gagal yang tidak bisa diperbaiki), BERHENTI dan tanyakan; jangan menebak lalu meneruskan. Catat statusnya sebagai 'sedang' di docs/progress.md beserta apa yang sudah dan belum dikerjakan agar bisa dilanjutkan oleh sesi atau agen lain.
9. Bila saya mengirim 'ulangi' atau 'perbaiki tahap X', kerjakan perbaikan di tahap itu (commit terpisah) dan berhenti lagi; jangan maju.
10. Prompt rinci setiap tahap disimpan di docs/prompts/<nama-tahap>.md. Saat saya mengirim 'lanjut', baca berkas tahap berikutnya dari folder itu dan kerjakan sesuai isinya.
