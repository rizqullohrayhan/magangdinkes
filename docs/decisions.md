# Keputusan SIMAGANG

## R0 — Istilah Pembimbing

- Label peran menggunakan katalog `lang/id/terms.php`. Kunci `campus_supervisor` disiapkan untuk peran Pembimbing Kampus pada fase berikutnya.
- Area Pembimbing memakai `/pembimbing`. Nama rute `sv.*` dan nilai peran `supervisor` dipertahankan. Tautan GET dan HEAD ke `/pembina` dialihkan dengan 301, termasuk subpath dan query string. Otorisasi tetap diterapkan pada tujuan.
- Alamat demo `pembina@dinkes.test`, `ratna.pembina@dinkes.test`, dan `budi.pembina@dinkes.test` dipertahankan sebagai identitas akun. Seeder mencocokkan akun demo berdasarkan alamat email. Test arsitektur mengecualikan tiga alamat tersebut secara eksplisit.
- R0 mengubah teks aplikasi dan data contoh yang dihasilkan seeder. Nama orang, jabatan resmi, dan riwayat audit yang tersimpan dipertahankan. Sebutan pada jabatan contoh Ratna diperlakukan sebagai deskripsi peran demo.
- Migrasi ulang dan seeder demo diverifikasi pada SQLite sementara dengan penyimpanan berkas terisolasi.
