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
