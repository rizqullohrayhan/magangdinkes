# Preview Debug Sertifikat

Tambahkan route preview PDF sertifikat sementara untuk SDMK pada environment
local/testing. Render PDF inline dari model sertifikat sementara tanpa
menyimpan berkas atau membuat record database. Lindungi route dengan
autentikasi, role `hr_admin`, dan policy sertifikat. Tambahkan feature test
untuk preview tanpa persistensi, pembatasan role, dan nonaktif di production.
Hapus `dd()` aktif dari alur pembuatan draft agar proses normal tetap berjalan.
