# Inventaris Select2 aplikasi

Kecil berarti maksimal 20 opsi. Sedang berarti maksimal 200 opsi. Jumlah opsi dari basis data berubah mengikuti isi master dan periode. Pencarian lokal muncul mulai delapan opsi dan selalu tersedia pada sub-bidang berkuota. AJAX mencari mulai dua karakter dan menampilkan 20 hasil per halaman.

| Halaman | Field | Ukuran | Sumber | Mode |
| --- | --- | --- | --- | --- |
| Pengajuan publik | institution_id | Tumbuh | Master institusi | AJAX publik |
| Pengajuan publik | preferred_subdivision_id | Kecil/sedang | Bidang, sub-bidang, kuota periode | Lokal, diperbarui saat periode berubah |
| Pengajuan publik, setiap anggota | members[*][education_level] | Kecil, lima opsi | Enum jenjang | Lokal |
| Login | Tidak ada field select | — | — | — |
| SDMK, daftar pengajuan | status | Kecil | Enum status pengajuan | Lokal |
| SDMK, modal Terima & Tempatkan massal | supervisor_id | Tumbuh | Pembimbing | AJAX SDMK |
| SDMK, modal Terima & Tempatkan massal | attendance_location_id | Kecil/sedang | Master lokasi | Lokal |
| SDMK, Terima & Tempatkan per anggota dan nilai bersama | subdivision_id, attendance_location_id | Kecil/sedang | Kuota, sub-bidang, lokasi | Lokal, diperbarui menurut periode dan sub-bidang |
| SDMK, Terima & Tempatkan per anggota dan nilai bersama | supervisor_id | Tumbuh | Pembimbing aktif di sub-bidang terpilih | AJAX SDMK |
| SDMK, filter penempatan | Status, subdivision_id | Kecil/sedang | Enum status, master sub-bidang | Lokal |
| SDMK, filter penempatan | supervisor_id | Tumbuh | Pembimbing | AJAX SDMK |
| SDMK, modal Ubah Penempatan | subdivision_id, attendance_location_id | Kecil/sedang | Kuota, sub-bidang, lokasi | Lokal, diperbarui menurut periode dan sub-bidang |
| SDMK, modal Ubah Penempatan | supervisor_id | Tumbuh | Pembimbing aktif di sub-bidang terpilih | AJAX SDMK |
| SDMK, rekap kehadiran | subdivision_id | Kecil/sedang | Master sub-bidang | Lokal |
| SDMK, pengajuan sertifikat | Status | Kecil | Opsi status halaman sertifikat | Lokal |
| SDMK, audit log | user_id | Tumbuh | Akun | AJAX SDMK |
| SDMK, master data sub-bidang, kuota, pembimbing dan lokasi | division_id, subdivision_id | Kecil/sedang | Master organisasi | Lokal |
| SDMK, master institusi | type | Kecil | Enum jenis institusi | Lokal |
| SDMK, pengaturan | attendance_photo_mode | Kecil, dua opsi | Statis | Lokal |
| Pembimbing, papan tugas | status | Kecil | Enum status tugas | Lokal |
| Pembimbing, laporan akhir | decision | Kecil, dua opsi | Statis | Lokal |
| Pembimbing, proyek baru dan edit | status | Kecil | Enum status proyek | Lokal |
| Pembimbing, proyek baru dan edit | renstra_item_id | Tumbuh | Master Renstra | AJAX pembimbing |
| Pembimbing, tambah anggota proyek | placement_id | Tumbuh | Peserta aktif dalam penempatan pembimbing | AJAX, mengecualikan peserta yang sudah menjadi anggota |
| Pembimbing, tambah dan edit tugas | assigned_to, priority, status | Terbatas pada anggota proyek dan enum | Anggota proyek, enum prioritas dan status | Lokal |
| Peserta, izin | type | Kecil | Enum jenis izin | Lokal |
| Peserta, tugas | status | Kecil | Enum status tugas | Lokal |
| Peserta, log aktivitas baru dan edit | task_id | Tumbuh | Tugas pada penempatan aktif | AJAX peserta |
| Peserta, produk laporan akhir baru dan edit | Tipe produk | Kecil | Enum jenis produk | Lokal |
| Modal keputusan bersama | Tidak ada field select | — | — | — |

Filter kode pengajuan di halaman penempatan menggunakan input teks. Tabel penempatan per anggota mengikuti daftar anggota tersimpan. Repeater yang mengkloning template berada di form pengajuan publik dan produk laporan akhir.

## Pengecualian

- Jumlah baris dan navigasi halaman dibuat serta dikelola oleh DataTables.
- Pemilih demo-role memakai submit langsung dan hanya tampil di lingkungan demo lokal.
- Inventaris Blade tidak menemukan select tersembunyi atau milik pustaka lain.

## Perilaku dan fallback

- Sub-bidang penuh masih dapat dipilih sebagai preferensi pengajuan publik. SDMK melihat kuota dan status opsi menurut periode. Pencarian sub-bidang mencakup nama bidang induk.
- Opsi native pada halaman tetap dirender agar select yang sudah terisi berfungsi bila bundel Select2 gagal dimuat. Pencarian Select2 pada daftar besar memakai endpoint berpaginasi. Pilihan bergantung periode di SDMK tetap memakai skrip formulir untuk mengambil opsi dan memulihkan pilihan sebelumnya.
- JavaScript dan CSS inti Select2 dilayani langsung dari public/select2-4.2.0. DataTables dan Select2 berbagi jQuery dari Vite. Setelah Select2 aktif, kontrol asli disembunyikan dan tetap menyimpan nilai yang dikirim oleh formulir.

## Cara mencoba

1. Buka /ajukan-magang. Cari institusi dengan minimal dua karakter, tambah dan hapus anggota, pilih jenjang dengan keyboard, lalu ubah periode dan cari sub-bidang lewat nama bidang.
2. Masuk melalui /login sebagai akun demo SDMK lokal sdmk@dinkes.test dengan kata sandi password. Buka /sdmk/pengajuan. Coba filter status, modal Terima & Tempatkan massal, dan form per anggota pada detail pengajuan grup. Ubah tanggal dan sub-bidang untuk memeriksa kuota, pembimbing, dan lokasi.
3. Buka /sdmk/penempatan. Coba filter pembimbing dan modal Ubah Penempatan. Buka /sdmk/audit-log dan coba filter pengguna serta ekspor CSV.
4. Buka /sdmk/pengaturan. Ubah mode foto presensi, simpan, lalu buka kembali halaman untuk memeriksa nilai tersimpan.
5. Masuk sebagai akun demo pembimbing lokal pembina@dinkes.test dengan kata sandi password. Buka /pembimbing/project dan cari Renstra atau peserta aktif pada proyek sendiri.
