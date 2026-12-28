# Aplikasi Magang Dinas Kesehatan Provinsi Jawa Timur

Aplikasi manajemen magang/PKL berbasis Laravel, PHP 8.2+, MySQL, Blade, dan Bootstrap 5.

## Instalasi

1. Jalankan `composer install`.
2. Salin `.env.example` ke `.env`, lalu atur `APP_ENV`, `APP_URL`, kredensial MySQL, `MAIL_*`, `QUEUE_CONNECTION=database`, dan zona waktu aplikasi.
3. Jalankan `php artisan key:generate`.
4. Jalankan `php artisan migrate --seed`. Dokumen pribadi disimpan di disk private.
5. Jalankan `php artisan serve`.

## Queue dan scheduler

Jalankan worker queue: `php artisan queue:work --tries=3`.

Daftarkan cron berikut agar scheduler Laravel berjalan setiap menit:

```cron
* * * * * cd /path/to/simagang && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan `attendance:mark-absent` setiap hari pukul 23:30 Asia/Jakarta dan `photos:purge` pukul 02:30 Asia/Jakarta. Perintah absensi menerima `--date=YYYY-MM-DD` untuk pemrosesan manual.

## Akun demo lokal

Seeder demo hanya dijalankan saat `APP_ENV=local`. Kata sandi semua akun demo adalah `password`.

| Peran | Email |
|---|---|
| SDMK | `sdmk@dinkes.test` |
| Pembimbing | `pembina@dinkes.test` |
| Peserta | `peserta@dinkes.test` |
| Pimpinan | `pimpinan@dinkes.test` |

## Route utama

| Fungsi | URL |
|---|---|
| Landing dan pengajuan publik | `/`, `/ajukan-magang`, `/cek-status` |
| Verifikasi sertifikat | `/verifikasi-sertifikat` dan QR `/verifikasi-sertifikat/{verification_code}` |
| SDMK | `/sdmk`, `/sdmk/rekap-kehadiran`, `/sdmk/pengajuan-sertifikat`, `/sdmk/audit-log` |
| Pembimbing | `/pembimbing` |
| Peserta | `/peserta` dan `/peserta/sertifikat` |
| Pimpinan | `/pimpinan` dan `/pimpinan/daftar-sertifikat` (baca-saja) |

Route SDMK, pembimbing, peserta, dan pimpinan dilindungi middleware autentikasi serta role. File privat diunduh melalui endpoint yang memeriksa Policy.

Tautan lama di `/pembina` dialihkan permanen ke `/pembimbing`.

## Penerbitan sertifikat

SDMK membuat draft dari `/sdmk/pengajuan-sertifikat`. Draft satu peserta langsung tersedia dan pembuatan massal berjalan melalui queue. SDMK mengunduh draft, menandatanganinya di luar aplikasi, lalu mengunggah PDF final beserta nomor dan tanggal terbit. Peserta dapat mengunduh PDF terbit dari `/peserta/sertifikat`. QR menunjukkan status penerbitan atau pencabutan.

Pada seeder lokal, Kevin Saputra memiliki contoh draft dan Anisa Wulandari memiliki contoh sertifikat terbit.

## Presensi

Presensi dengan foto membutuhkan HTTPS, akses kamera depan dan GPS. Aktifkan ekstensi PHP GD dengan FreeType, EXIF, serta Fileinfo. Gunakan cache bersama seperti database atau Redis jika aplikasi berjalan pada beberapa proses atau server.

Jam pulang minimal dapat diatur oleh SDMK. Peserta yang mengalami kendala kamera dapat mengajukan Koreksi Presensi. SDMK dapat memilih mode darurat tanpa foto dari halaman Pengaturan.

## Pengujian

```sh
php artisan migrate:fresh --seed
php artisan test
```

Suite mencakup keamanan peran, alur aplikasi dan portal peserta/pembimbing, enum, serta rumus rekap kehadiran.
