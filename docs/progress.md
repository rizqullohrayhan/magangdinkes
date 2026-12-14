# Documentation progress

| Stage | Status | Date | Commit |
| --- | --- | --- | --- |
| D1 | selesai | 2026-12-07 | 1c4153b835398420b42f3c527fb7ba749b2da285 |
| D2 | selesai | 2026-12-07 | ba453976c3a7ea42f037ba11d05c1ac70004ae45 |
| D3 | selesai | 2026-12-07 | 8b547934df478afb2705419299bc182749c85138 |
| D4 | selesai | 2026-12-07 | 08eb7a30abad2a6864fd5ba397e2607d63e0cd8e |
| D5 | selesai | 2026-12-07 | ac3a2efcc3ef77663b4beee9b281441ca800947c |
| Halaman Profil | selesai | 2026-12-07 | `Halaman profil selesai` |
| Kuota sub-bidang tanpa periode | selesai | 2026-12-07 | 1ca0ab81efaeb0125a5c311e7d5216f58459a77d |
| Preview Debug Sertifikat | selesai | 2026-12-09 | 6f83539877973f5e13919f82b05fe2c529c139e8 |
| Landing manfaat peserta | selesai | 2026-12-10 | 7b6a4342cee8ae90fc9517cd4b18a58f8d1381e1 |
| Landing page referensi | selesai | 2026-12-11 | 07649a1e8ddceba85671e4adfe583fd86b7e1d7a |
| Syarat pendaftaran landing | selesai | 2026-12-11 | cfc50fb54c14b06e99809f9b78a22f6b26db1d30 |
| Footer halaman publik | selesai | 2026-12-11 | 5137ebab53fed6ae8c824c028623e388fcb1a161 |

### Preview Debug Sertifikat

Route preview terproteksi dan respons PDF inline sudah ditambahkan. Atas
persetujuan pengguna, renderer mengirim nilai sementara untuk template lokal:
latar transparan, tanpa gambar tanda tangan, dan identitas penanda tangan
bertuliskan pratinjau. Preview tidak menulis file atau membuat record
sertifikat. Targeted test lulus 9/9; seluruh suite lulus 152 test dengan satu
skip. Migrasi dan seeder SQLite in-memory berhasil.

### Landing page referensi (selesai)

Header publik bersama, logo lokal, foto gedung Dinkes yang dioptimalkan, hero
hijau, panel statistik, dan tata letak responsif sudah
diterapkan. Browser visual check lulus pada desktop dan ponsel tanpa horizontal
overflow; menu collapse dapat dibuka. Blade berhasil dikompilasi dan
`LandingBenefitsTest` lulus (2 tests, 53 assertions).

Pada revisi navigasi, baris "Portal Magang dan PKL" serta tautan anchor bagian
dihapus. Header publik yang sama kini digunakan pada landing, Ajukan Magang,
Cek Status, Verifikasi Sertifikat, dan Masuk; semua halaman memakai logo Dinkes
dan tautan yang sama. Header dipindahkan ke layout publik bersama, dan test
feature memverifikasi header pada halaman publik tersebut.

Suite lengkap menghasilkan 154 passed, 2 failed, 3 errors, dan 1 skipped.
Kegagalan terpisah dari file landing dan tetap muncul saat dua test terkait
dijalankan sendiri: `AcceptanceLetterTest` tidak menemukan session errors dan
`DataFoundationTest` mengharapkan satu record tetapi mendapat nol. Tiga error
lainnya berasal dari kelas `PhpOffice\PhpSpreadsheet\Spreadsheet` yang tidak
terpasang, dikonfirmasi lewat Composer. Dependensi tidak ditambahkan tanpa
persetujuan.

Migrasi dan seeder berhasil pada SQLite in-memory. Database MySQL default tidak
di-reset karena perintah `migrate:fresh` pada koneksi itu akan menghapus data.

### Syarat pendaftaran landing (selesai)

Bagian syarat pendaftaran kini berupa kartu checklist responsif; keempat syarat
dan maknanya dipertahankan. Tinggi kartu syarat dan kuota sama-sama 596 px pada
viewport desktop 1440 px, dengan ukuran judul 20 px yang seragam. Footer
diperbarui dengan identitas visual, kolom navigasi, dan copyright yang
terpusat. Sesuai konfirmasi pengguna, tautan "Mulai pengajuan" dan "Kembali ke
atas" tetap dihapus; penutup anchor yang tersisa juga dibersihkan.

`LandingBenefitsTest` lulus (2 tests, 64 assertions); Blade berhasil
dikompilasi. Migrasi dan seeder berhasil di SQLite in-memory. Browser check
desktop dan ponsel mengonfirmasi posisi tengah copyright tanpa horizontal
overflow.

Suite lengkap menghasilkan 155 passed, 2 failed, 3 errors, dan 1 skipped.
Kegagalan `AcceptanceLetterTest` dan `DataFoundationTest`, serta tiga error
PhpSpreadsheet yang belum terpasang, sama dengan baseline; tidak ada kegagalan
baru. Database MySQL dan dependency tidak diubah.

The `pre-docs` tag points to `9bf4234`, the independent commit that
incorporated the existing PHP changes before D1. The working copy of
`AGENTS.md` had separate edits before D1.

## D1 inventory

Each cell shows documented declarations before and after, followed by the
total. PHP types include classes, enums and traits. Named functions include
methods and the `setting()` helper. Anonymous functions and callbacks are
counted separately. The Blade row counts component templates with a leading
Blade documentation comment.

| Folder | PHP types or Blade components | Named PHP functions | Anonymous PHP functions or all JavaScript functions |
| --- | ---: | ---: | ---: |
| app/Console/Commands | 0 → 0 / 2 | 0 → 0 / 2 | 0 → 0 / 3 |
| app/DataTables | 0 → 0 / 14 | 0 → 0 / 40 | 0 → 0 / 110 |
| app/Enums | 0 → 16 / 16 | 0 → 31 / 31 | — |
| app/Http/Controllers | 0 → 0 / 8 | 1 → 1 / 23 | 0 → 0 / 5 |
| app/Http/Controllers/Auth | 0 → 0 / 3 | 0 → 0 / 8 | 0 → 0 / 2 |
| app/Http/Controllers/Hr | 0 → 0 / 12 | 0 → 0 / 49 | 0 → 0 / 15 |
| app/Http/Controllers/Intern | 0 → 0 / 2 | 0 → 0 / 29 | 0 → 0 / 1 |
| app/Http/Controllers/Supervisor | 0 → 0 / 1 | 0 → 0 / 36 | — |
| app/Http/Middleware | 0 → 1 / 1 | 0 → 1 / 1 | — |
| app/Http/Requests | 0 → 0 / 2 | 0 → 0 / 7 | 0 → 0 / 1 |
| app/Http/Requests/Auth | 0 → 0 / 2 | 1 → 1 / 8 | — |
| app/Http/Requests/Concerns | 0 → 0 / 1 | 0 → 0 / 1 | — |
| app/Http/Requests/Hr | 0 → 0 / 14 | 0 → 0 / 49 | 0 → 0 / 5 |
| app/Http/Requests/Intern | 0 → 0 / 7 | 0 → 0 / 18 | — |
| app/Http/Requests/Public | 0 → 0 / 2 | 0 → 0 / 8 | — |
| app/Http/Requests/Supervisor | 0 → 0 / 8 | 0 → 0 / 18 | 0 → 0 / 1 |
| app/Jobs | 0 → 0 / 2 | 0 → 0 / 5 | — |
| app/Models | 0 → 36 / 36 | 0 → 191 / 191 | 0 → 7 / 7 |
| app/Notifications | 0 → 0 / 7 | 9 → 9 / 21 | — |
| app/Policies | 0 → 13 / 13 | 0 → 60 / 60 | — |
| app/Providers | 0 → 1 / 1 | 0 → 2 / 2 | 0 → 5 / 5 |
| app/Rules | 0 → 3 / 3 | 0 → 5 / 5 | — |
| app/Services | 0 → 0 / 26 | 29 → 29 / 179 | 0 → 0 / 125 |
| app/Support | 1 → 1 / 1 | 0 → 3 / 3 | — |
| app/Traits | 0 → 0 / 1 | 0 → 0 / 1 | 0 → 0 / 3 |
| public/js | — | — | 0 → 0 / 97 |
| resources/js | — | — | 0 → 0 / 44 |
| resources/views/components | 0 → 0 / 6 | — | — |

## D1 verification

- `php tools/verify-comment-only.php` compares application PHP against
  `pre-docs`, including untracked PHP. The new verifier itself is the tooling
  exception. A temporary untracked PHP probe verified the failure path.
- The Git comparison against `pre-docs` showed no changes to JavaScript,
  Blade components or migrations.
- `php artisan migrate:fresh --seed` succeeded on SQLite in memory.
- Full tests returned 134 passed, one skipped and 1,968 assertions. A first
  run before D1 reported a missing private PDF in
  `PhaseThreeApplicationWorkflowTest.php:55`. The failure was absent
  when the suite ran without an overlapping test process.
- Pint ran in check mode on changed PHP. It reported formatting findings
  and suggested changes to executable tokens. No Pint fixes were applied.

## D1 findings

- Supervisor routes use `/pembimbing`. The project context still names
  `/pembina`, which the application retains as a legacy redirect.
- `Application::placement()` selects the oldest placement. Use
  `Application::placements()` to retrieve the full group.
- `CertificateSequence`, `Department` and `Role` have no application
  call sites identified. Certificate issuance uses SDMK-provided numbers.
- `Task::scopeDueSoon()` includes overdue unfinished tasks.

## D2 inventory and verification

Each cell shows documented declarations before and after, followed by
the total. Verification covered the class or trait, its declared methods,
and its anonymous functions.

| Folder | Classes or traits | Methods | Callbacks |
| --- | ---: | ---: | ---: |
| app/Services | 0 → 26 / 26 | 29 → 179 / 179 | 0 → 125 / 125 |
| app/Jobs | 0 → 2 / 2 | 0 → 5 / 5 | — |
| app/Console/Commands | 0 → 2 / 2 | 0 → 2 / 2 | 0 → 3 / 3 |
| app/Notifications | 0 → 7 / 7 | 9 → 21 / 21 | — |
| app/Traits | 0 → 1 / 1 | 0 → 1 / 1 | 0 → 3 / 3 |

The D2 scope came from the task message because the repository has no
`docs/prompts` directory. There are no `app/Actions` or `app/Observers`
directories. Across the cumulative changes since `pre-docs`, the PHP token
check passed and JavaScript, Blade component and migration diffs were empty.
The isolated SQLite in-memory migration and seed passed. Full tests returned
134 passed, one skipped and 1,968 assertions before and after D2. Pint ran in
check mode on the 38 changed PHP files and reported findings. No automatic
fixes were applied because the fixer set includes executable token changes.

## D2 findings

- Quota lookups in `quotaForPeriod()` use the requested start date alone.
  Reservation checks each touched quota by counting intersecting placements,
  while master data validates a quota against peak concurrent usage.
- AttendanceSummaryService aggregates attendance over a common query range
  and counts workdays against each individual placement's date range.
- AuditLogger masks only recognized top-level keys. The retained
  ApplicationAcceptedNotification has no application call sites identified
  and its message includes an initial password. The current acceptance flow
  uses password setup links.
- Leave and final report submissions store files inside the DB transaction
  without compensating file cleanup if the subsequent database write fails.

## D3 inventory and verification

Each cell shows documented declarations before and after. All declarations
in these folders have documentation after D3. The root controller count
was checked against the baseline declarations and corrected to 24 methods
and four callbacks.

| Folder | Classes or traits | Methods | Callbacks |
| --- | ---: | ---: | ---: |
| app/Http/Controllers | 0 → 8 | 1 → 24 | 0 → 4 |
| app/Http/Controllers/Auth | 0 → 3 | 0 → 8 | 0 → 2 |
| app/Http/Controllers/Hr | 0 → 12 | 0 → 49 | 0 → 15 |
| app/Http/Controllers/Intern | 0 → 2 | 0 → 29 | 0 → 1 |
| app/Http/Controllers/Supervisor | 0 → 1 | 0 → 36 | — |
| app/Http/Requests | 0 → 2 | 0 → 7 | 0 → 1 |
| app/Http/Requests/Auth | 0 → 2 | 1 → 8 | — |
| app/Http/Requests/Concerns | 0 → 1 | 0 → 1 | — |
| app/Http/Requests/Hr | 0 → 14 | 0 → 49 | 0 → 5 |
| app/Http/Requests/Intern | 0 → 7 | 0 → 18 | — |
| app/Http/Requests/Public | 0 → 2 | 0 → 8 | — |
| app/Http/Requests/Supervisor | 0 → 8 | 0 → 18 | 0 → 1 |
| app/DataTables | 0 → 14 | 0 → 40 | 0 → 110 |

D3 followed `docs/prompts/D3-Http.md`. There is no `app/Http/Resources`
directory. PHP token verification passed against `pre-docs`. There were no
JavaScript, Blade component or migration diffs. SQLite in-memory migration
and seed passed. Full tests returned 134 passed, one skipped and 1,968
assertions before and after D3. Pint checked the changed files and reported
findings. Its fixes were left unapplied because they include changes to
non-comment PHP tokens.

## D3 findings

- Public intake validation accepts an optional address. The submission
  service omits it when creating the application.
- The attendance report table caps page length at 100 and maps intern and
  subdivision ordering to foreign-key IDs. The CSV export retrieves every
  matching placement.
- The intern final-report page derives upload visibility from the first
  row of the current page of the report list. The upload service checks
  the actual latest report version.
- The intern certificate page queries all certificate states for the
  intern's placements, while the download service requires issued status.

## D4 inventory and verification

Each cell shows the documented count before and after D4. After D4, all
declarations and templates in the table have documentation.

| Folder | Classes or Blade components | Methods or functions | PHP callbacks |
| --- | ---: | ---: | ---: |
| public/js | — | 0 → 97 | — |
| resources/js | — | 0 → 44 | — |
| resources/views/components | 0 → 6 | — | — |
| database/factories | 28 → 28 | 1 → 84 | 0 → 56 |
| database/seeders | 0 → 9 | 2 → 10 | 0 → 2 |
| routes | — | — | 0 → 7 |

Also documented the route groups and six custom configuration files.
There is no application `config/notifications.php` file. JavaScript was
parsed and compared with Rolldown `minifySync` using `pre-docs` as the
reference. All six files produced identical minified output. The PHP
verifier recognizes leading Blade documentation comments and preserves
remaining template bytes. Laravel's Blade compiler produced identical
output for all six components. The cumulative PHP token check passed.
Migration diffs were empty.

SQLite in-memory migration and seed passed. The full suite returned 134
passed, one skipped and 1,968 assertions before and after D4. Pint reported
findings on 11 changed PHP files in check mode. No automatic fixes were
applied because the fixer set includes non-comment token changes.

## D4 findings

- The public application dropdown displays full subdivisions as selectable.
  The SDMK placement edit and group placement selectors disable options with
  no usable capacity.
- The attendance script requires explicit HTTPS and a secure context before
  allowing camera startup and suppresses document drag-and-drop on the
  attendance page.
- RenstraSeeder defines a local array without writing any records and is
  absent from DatabaseSeeder. The main office attendance location uses
  placeholder coordinates.

## D5 enforcement and final verification

PHPUnit discovers the Architecture suite through `phpunit.xml`. The
docblock test covers all 185 application types, 795 methods declared on
those types and one named helper. The explicit exemption list is empty.
The existing 282 application callbacks remain documented. A temporary
source file with an undocumented class and method failed the architecture
test with both declaration names. The temporary file was removed.

The final PHP token check passed against `pre-docs`. The two PHP
enforcement files are explicit exceptions because they are new tooling.
All six JavaScript files had identical minified output and the six
Blade components compiled identically. Migration diffs were empty.
In-memory SQLite migration and seeding passed. The application tests
retained 134 passes and one skip. The new architecture test adds one
pass and two assertions, for 135 passes, one skip and 1,970 assertions.
Pint passed for the architecture test and reported style findings in
the PHP verifier. The verifier was checked without applying Pint fixes.

The documentation requirement is recorded in `AGENTS.md` and the
enforcement decisions are recorded in `docs/decisions.md`.

## Paket perubahan email dan revisi pengajuan ulang — 14 Desember 2026

| Bagian | Status | Tanggal | Commit |
|---|---|---|---|
| A — Ganti email | selesai | 2026-12-14 | 9861820 |
| B — Revisi pengajuan ulang dan pembatalan | selesai | 2026-12-14 | db46a0e |

Bagian A mencakup profil, bantuan SDMK, pemulihan, audit dan perintah konsol. Migrasi dan pengaturan email diterapkan ke MySQL lokal. Pengujian terpisah SQLite menghasilkan 186 lulus, 0 gagal dan 1 dilewati karena SIMAGANG_RACE_DATABASE belum diatur. Bagian B selesai. Pencocokan tiga sinyal, konfirmasi SDMK, pembatalan, riwayat dan notifikasi sudah diuji. Migrasi metadata pembatalan dan arsip draf diterapkan ke MySQL lokal. Hasil awal 186 lulus dan 1 dilewati. Hasil akhir 192 lulus, 0 gagal dan 1 dilewati karena SIMAGANG_RACE_DATABASE belum diatur. Seluruh bagian paket selesai.
