# Keputusan SIMAGANG

## R0 — Istilah Pembimbing

- Label peran menggunakan katalog `lang/id/terms.php`. Kunci `campus_supervisor` disiapkan untuk peran Pembimbing Kampus pada fase berikutnya.
- Area Pembimbing memakai `/pembimbing`. Nama rute `sv.*` dan nilai peran `supervisor` dipertahankan. Tautan GET dan HEAD ke `/pembina` dialihkan dengan 301, termasuk subpath dan query string. Otorisasi tetap diterapkan pada tujuan.
- Alamat demo `pembina@dinkes.test`, `ratna.pembina@dinkes.test`, dan `budi.pembina@dinkes.test` dipertahankan sebagai identitas akun. Seeder mencocokkan akun demo berdasarkan alamat email. Test arsitektur mengecualikan tiga alamat tersebut secara eksplisit.
- R0 mengubah teks aplikasi dan data contoh yang dihasilkan seeder. Nama orang, jabatan resmi, dan riwayat audit yang tersimpan dipertahankan. Sebutan pada jabatan contoh Ratna diperlakukan sebagai deskripsi peran demo.
- Migrasi ulang dan seeder demo diverifikasi pada SQLite sementara dengan penyimpanan berkas terisolasi.

## R1 - Pengajuan kelompok

- Pengajuan dan kode pelacakan berlaku untuk satu kelompok. Anggota pertama adalah ketua. Data diri lama tetap menyimpan data ketua, termasuk alamat domisili bersama yang digunakan untuk profil peserta. Batas awal adalah 15 anggota dan dapat diatur oleh SDMK.
- Migrasi baru mengisi satu anggota ketua untuk masing-masing pengajuan lama dan mengaitkan penempatan yang sudah ada. Metadata surat lama dan NIM/NIS lama yang kosong tetap boleh null. Pengajuan publik baru wajib mengisi metadata surat dan NIM/NIS setiap anggota.
- Sub-bidang pilihan pengaju menjadi nilai awal. Verifikasi manual menyimpan keputusan dan penempatan setiap anggota dalam satu transaksi. Aksi massal memproses pengajuan berurutan dan melewati satu kelompok utuh jika kapasitasnya kurang.
- Kapasitas dihitung pada irisan tanggal yang inklusif dengan penempatan aktif dan baris lain yang diterima. Harus ada kuota yang berlaku saat penempatan dimulai. Setiap jendela kuota yang tersentuh ikut diperiksa. Kunci baris kuota diambil sesuai urutan ID.
- Status pengajuan diterima bila minimal satu anggota diterima. Hasil publik menampilkan status, jumlah keputusan, dan riwayat tanpa catatan bebas. Ketua menerima ringkasan melalui email dan setiap peserta yang diterima mendapat tautan pengaturan kata sandi.
- Demo lokal tersedia dengan kode pelacakan `INT-20261125-SUBM02`. Pengujian konkurensi memakai skema MySQL terisolasi yang sudah dimigrasi melalui `SIMAGANG_RACE_DATABASE`. Suite standar tetap dapat dijalankan dengan SQLite. Rollback skema ditolak saat sudah ada pengajuan dengan lebih dari satu anggota.

## R2 - Surat penerimaan

- Template Word resmi menjadi bawaan dan disimpan tanpa perubahan. PHPWord mengisi data pengajuan dan menggandakan baris tabel. Nomor urut selalu berupa titik-titik. Jenjang diploma menggunakan label enum jika jenjang D1 sampai D4 tidak tercantum di isian program studi.
- Job antrean mulai setelah transaksi verifikasi berhasil. Jika pengaturan kontak atau penanda tangan belum lengkap, SDMK dapat melengkapinya dan membuat draft dari daftar surat. Metadata pengantar lama yang belum tersedia dibiarkan kosong di Word. Penempatan yang telah dibatalkan dikeluarkan saat draft dibuat ulang.
- Template unggahan disimpan sebagai versi privat. Mengaktifkan kembali bawaan mempertahankan riwayat unggahan. Placeholder tambahan yang tidak dikenal diberi peringatan dan tetap berada di draft.
- Penempatan yang berubah menandai surat untuk ditinjau. Draft baru mengganti salinan sistem. PDF terbit diperbarui melalui unggah PDF dan alasan oleh SDMK. Nomor dan tanggal final mengikuti isian SDMK, sedangkan pemeriksaan tanda tangan dilakukan di luar SIMAGANG.
- Setelah cek status dengan CAPTCHA berhasil, tautan PDF berlaku sepuluh menit. Peserta yang diterima dapat mengunduh PDF dari dasbor dengan akun sendiri.
- Pada lingkungan lokal, demo pengajuan `INT-20261101-DEMO01` memiliki draft dan pengaturan contoh. Pengujian migrasi menggunakan basis data terisolasi.

## R3 - Sertifikat diterbitkan oleh SDMK

- SDMK adalah satu-satunya peran yang membuat draft, menerbitkan, mengganti PDF final, dan mencabut sertifikat. Pimpinan memakai dasbor dan daftar sertifikat baca-saja. Penandatanganan dan pemeriksaan tanda tangan berlangsung di luar SIMAGANG.
- Pembuatan tunggal berjalan sinkron. Pembuatan massal memakai queue dan menyimpan status pekerjaan per penempatan. Alasan kegagalan tetap tampak sampai SDMK mencoba lagi.
- Nomor dan tanggal terbit diinput SDMK. Tabel `certificate_sequences` deprecated dan dipertahankan untuk data historis. Data lama `requested` dan `approved` menjadi draft. Nomor lama yang sudah ada tetap tersimpan dan baru ditampilkan publik ketika sertifikat terbit atau dicabut. Draft hasil migrasi dibuatkan PDF dari daftar SDMK.
- Sertifikat lama yang ditolak dapat diproses kembali pada baris yang sama. Pencabutan menutup akses unduhan final dan tetap dapat diperiksa melalui QR. Periode, bidang, dan nama tertera tersedia bagi publik saat sertifikat terbit atau dicabut.
- PDF draft menyisakan titik-titik untuk nomor dan mempertahankan QR yang sama saat dibuat ulang dan diterbitkan. Logo PNG/JPEG dipakai jika tersedia di `public/images/logos`.
- Ringkasan presensi membaca nilai status mentah pada hasil agregasi agar presensi hadir dihitung untuk ambang penerbitan.

## R4 - Kamera presensi dan jam pulang minimal

- Presensi memakai kamera depan melalui HTTPS dan JPEG dari canvas. Token berlaku lima menit, sekali pakai, dan terikat ke pengguna, penempatan, tanggal WIB serta jenis presensi. Cache bersama diperlukan antarproses.
- JPEG diverifikasi memakai Fileinfo, GD, dan EXIF. Batas berkas 2 MB dan lebar 1280 px. Sisi pendek minimal 120 px dan sisi panjang minimal 160 px. EXIF waktu asli memakai offset yang tersedia atau WIB jika offset kosong. Server menambahkan waktu WIB, nama dan koordinat sebelum menyimpan JPEG privat.
- SHA-256 dan dHash 64 bit dihitung dari foto sebelum stempel. Ambang jarak Hamming default 6 dan dapat diatur lewat `ATTENDANCE_PHOTO_DHASH_THRESHOLD`. Perbandingan memakai foto masuk dan pulang dalam 30 hari terakhir pada penempatan yang sama. Foto lama yang masih tersedia dan belum punya hash diperiksa saat dibutuhkan. Foto dengan komposisi atau latar sangat mirip dapat salah terdeteksi. Kamera virtual dan pembuktian keaslian sumber kamera masuk Fase 2.
- Mode darurat `off` tetap membutuhkan GPS. Nilai foto kosong didukung skema yang sudah ada. Pembimbing tetap dapat melihat koordinat dan membuka OpenStreetMap saat meninjau presensi luar radius.
- Batas pulang awal 16:00 WIB. Jumat mengikuti batas umum ketika pengaturan Jumat kosong. Setelah melewati batas, peserta memuat ulang halaman agar tombol mengikuti waktu server terbaru. Koreksi Presensi tetap mengikuti proses persetujuan Pembimbing.

## R5 - Tautan tracking dan hasil produk

- Tautan tracking project dan tautan tugas memakai HTTP atau HTTPS. Maksimal 10 tautan per tugas. Peserta yang ditugaskan dan Pembimbing yang memiliki akses tugas dapat menambahkan tautan. Penghapusan hanya oleh pembuat tautan.
- Maksimal 20 produk aktif per penempatan, terurut menurut penambahan. Produk tetap tersedia saat versi laporan berubah. Persetujuan laporan mengunci semua perubahan produk. Penempatan selesai menyediakan akses baca-saja.
- Berkas produk bersifat privat dan diunduh oleh peserta pemilik atau Pembimbing yang ditugaskan. Penghapusan lunak menutup akses unduh dan mempertahankan berkas untuk riwayat. Berkas yang diganti dihapus setelah transaksi berhasil.
- `FINAL_PRODUCT_MAX_FILE_MB` mengatur batas ukuran per berkas (default 20 MB). Batas PHP dan web server harus mendukung ukuran total pengiriman. `REQUIRE_FINAL_PRODUCTS` default `false`. Jika aktif, sertifikat memerlukan minimal satu produk aktif.

## D5 - Penegakan docblock

- PHPUnit menjalankan suite Architecture bersama Unit dan Feature lewat
  `php artisan test`. `php artisan test --testsuite=Architecture` menjalankan
  pemeriksaan docblock saja.
- Pemeriksaan memindai seluruh PHP di `app/` dan merefleksikan class, trait,
  interface, enum, dan method yang dideklarasikan langsung pada tipe bernama.
  Method warisan, method yang diimpor dari trait, dan method bawaan enum
  berada di luar deklarasi asli. Class anonim dan fungsi bernama diperiksa
  dari deklarasi sumber. Daftar pengecualian saat ini kosong.
- Tes menegakkan keberadaan docblock. Ringkasan APA dan MENGAPA, batasan,
  aturan bisnis, efek samping, serta tag yang relevan dinilai saat review.
  Docblock diperbarui bersama perubahan kode.
- Tag `pre-docs` menunjuk ke `9bf4234`. Pemeriksa token mengecualikan tepat
  dua berkas PHP yang dibuat untuk dokumentasi, yaitu pemeriksa itu sendiri
  dan `tests/Architecture/DocblockTest.php`. `phpunit.xml` mendaftarkan
  suite agar pemeriksaan berjalan pada perintah tes standar.
- JavaScript dipastikan menghasilkan keluaran minifikasi Rolldown yang
  sama dengan baseline. Keenam komponen Blade menghasilkan kode kompilasi
  yang sama dan migration sama dengan baseline.

## Select2 Formulir

- Dropdown Blade memakai komponen select bersama atau atribut data-select2 untuk markup khusus. Lookup daftar yang tumbuh menggunakan pagination, pembatasan peran, dan dua karakter minimum.
- Preferensi sub-bidang pada pengajuan publik mengikuti aturan penerimaan yang sudah ada. Lihat inventaris, pengecualian, dan cara mencoba di select2.md.

## Halaman Profil

- Divisi/Subdivisi peserta diambil dari placement berstatus aktif. Jika tidak ada, profil memakai placement dengan tanggal mulai paling baru. Akun lain memakai penugasan dari data pembimbing jika tersedia. Akun tanpa penugasan menampilkan tanda pisah.

- Nama dan email berasal dari `users`. NIM/NIS, kampus, jurusan, dan jenjang berasal dari profil peserta. Semua identitas tersebut hanya dapat dilihat melalui halaman profil.
- Nomor HP tetap bersumber dari `interns.phone` bagi peserta dan `supervisors.phone` bagi Pembimbing. Kolom baru `users.phone` dipakai oleh SDMK dan pimpinan. Kontak darurat baru disimpan di `interns` bersama alamat yang sudah ada.
- Foto hanya bisa diunggah, diunduh, atau dihapus oleh pemilik akun. Batasnya 2 MiB dan 2048 piksel per sisi. Referensi ada di `users.profile_photo_path` dan berkas disimpan di direktori privat `profile-photos`.
- Perubahan kontak diaudit dengan nilai lama dan baru. Penggantian kata sandi dan perubahan foto dicatat sebagai kejadian tanpa snapshot. Penggantian kata sandi merotasi token ingat saya dan ID sesi aktif, menghapus sesi database lain, serta mengaktifkan pemeriksaan hash sesi pada rute web.
- Draft surat penerimaan dan sertifikat tidak mengambil nomor HP, alamat, atau kontak darurat dari profil akun. Nomor narahubung surat berasal dari pengaturan surat sehingga perubahan profil tidak menandai draft usang atau mengubah dokumen terbit.
## Kuota sub-bidang tanpa periode

- Setiap sub-bidang memiliki maksimal satu kuota yang dapat diubah SDMK. Sisa kuota untuk sebuah jadwal adalah kapasitas dikurangi jumlah penempatan aktif terbanyak pada hari yang sama. Tanggal mulai dan akhir penempatan ikut dihitung.
- Persetujuan dan perubahan penempatan memakai penguncian bersama perubahan master kuota. Penurunan kuota harus tetap mencakup puncak penempatan aktif hari ini dan mendatang.
- Formulir keputusan kelompok menghitung sisa kuota dari perubahan keterisian per tanggal yang dikirim API SDMK, ditambah penempatan anggota lain yang dipilih dalam formulir. Persetujuan tetap memvalidasi ulang ketersediaan di server.
- Migration memilih kapasitas periode yang mencakup hari migration. Jika tidak ada, migration memilih baris dengan tanggal mulai terbaru. Kolom tanggal dan baris duplikat dihapus. Simpan cadangan tabel sebelum menjalankan migration pada basis data yang digunakan karena rollback hanya mengembalikan struktur periode dengan tanggal pengganti.
## Impor Renstra

- SDMK dapat mengunduh template dan mengimpor CSV UTF-8 dengan pemisah koma atau titik koma dari halaman Master Data Renstra. Kolom yang didukung adalah `code`, `program_name`, `indicator`, dan `is_active`. Kode boleh kosong, sedangkan status kosong berarti aktif.
- Berkas dibatasi 2 MiB dan 1.000 baris data. Semua baris divalidasi sebelum penyimpanan. Kombinasi kode, program, dan indikator yang persis sama dilewati agar impor ulang tidak menimpa status atau mengubah referensi proyek. Penambahan tercatat melalui audit model.
- Impor XLSX membaca lembar pertama dengan urutan kolom yang sama seperti CSV. Gunakan nilai biasa di sel dan gunakan format Teks untuk kode dengan nol di depan. Ukuran XLSX setelah diekstrak dibatasi 8 MiB.

## Impor Pembimbing

- SDMK dapat mengimpor CSV UTF-8 atau XLSX dengan kolom `name`, `email`, `employee_number`, `position`, `phone`, dan `subdivision_code`. Hanya nama dan email yang wajib diisi. Kode yang diisi harus merujuk ke satu sub-bidang aktif.
- Email Pembimbing yang sudah terdaftar atau berulang dalam berkas dilewati. Email milik peran lain atau akun yang telah dihapus menghentikan impor. Akun dan profil dibuat dalam satu transaksi, lalu akun baru menerima tautan pengaturan kata sandi setelah transaksi berhasil.
