<?php

namespace Database\Seeders;

use App\Enums\ActivityLogStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\EducationLevel;
use App\Enums\FinalReportStatus;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLocation;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\FinalReport;
use App\Models\GradeComponent;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\AcceptanceLetterService;
use App\Services\CertificatePdfService;
use App\Services\CertificateWorkflowService;
use App\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Populate example accounts and their related internship workflow records. */
class DemoSeeder extends Seeder
{
    /** Populate example accounts and their related internship workflow records. */
    public function run(): void
    {
        $password = Hash::make('password');

        // Create the primary demo account for each role.
        $hrAdmin = User::query()->updateOrCreate(
            ['email' => 'sdmk@dinkes.test'],
            [ 
                'name' => 'Sari Wulandari, S.KM',
                'password' => $password,
                'role' => UserRole::HR_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $executive = User::query()->updateOrCreate(
            ['email' => 'pimpinan@dinkes.test'],
            [
                'name' => 'Dr. Arief Santoso, M.Kes',
                'password' => $password,
                'role' => UserRole::EXECUTIVE,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $subSdmkes = Subdivision::query()->where('code', 'SDMKes')->firstOrFail();
        $subSurvim = Subdivision::query()->where('code', 'Survim')->firstOrFail();
        $subPpa = Subdivision::query()->where('code', 'PPA')->firstOrFail();
        $subPromkes = Subdivision::query()->where('code', 'Promkes')->firstOrFail();

        $mainLocation = AttendanceLocation::query()->where('name', 'Kantor Dinkes Jatim')->firstOrFail();

        // Create supervisor profiles, including the primary demo supervisor.
        $supervisorSpecs = [
            [
                'email' => 'pembina@dinkes.test',
                'name' => 'dr. Hendra Prasetyo',
                'subdivision' => $subSdmkes,
                'nip' => '198204152010011012',
                'position' => 'Ketua Tim Kerja SDMK',
                'phone' => '081234560001',
            ],
            [
                'email' => 'ratna.pembina@dinkes.test',
                'name' => 'Ns. Ratna Kusuma, S.Kep',
                'subdivision' => $subSurvim,
                'nip' => '198609212011012008',
                'position' => __('terms.supervisor').' Surveilans dan Imunisasi',
                'phone' => '081234560002',
            ],
            [
                'email' => 'budi.pembina@dinkes.test',
                'name' => 'Budi Santoso, S.Si',
                'subdivision' => $subPpa,
                'nip' => '198501102009031004',
                'position' => 'Perencana Program Ahli Muda',
                'phone' => '081234560003',
            ],
        ];

        $supervisors = [];
        foreach ($supervisorSpecs as $spec) {
            $user = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => $password,
                    'role' => UserRole::SUPERVISOR,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $supervisors[$spec['subdivision']->code] = Supervisor::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'subdivision_id' => $spec['subdivision']->id,
                    'employee_number' => $spec['nip'],
                    'position' => $spec['position'],
                    'phone' => $spec['phone'],
                ]
            );
        }

        // Create intern profiles, including the primary demo intern.
        $unair = Institution::query()->where('name', 'Universitas Airlangga')->firstOrFail();
        $its = Institution::query()->where('name', 'Institut Teknologi Sepuluh Nopember')->firstOrFail();
        $unesa = Institution::query()->where('name', 'Universitas Negeri Surabaya')->firstOrFail();
        $poltekkes = Institution::query()->where('name', 'Poltekkes Kemenkes Surabaya')->firstOrFail();
        $ub = Institution::query()->where('name', 'Universitas Brawijaya')->firstOrFail();
        $smkn2 = Institution::query()->where('name', 'SMK Negeri 2 Surabaya')->firstOrFail();

        $internSpecs = [
            [
                'email' => 'peserta@dinkes.test',
                'name' => 'Rayhan Pratama',
                'institution' => $unair,
                'student_number' => '102211133001',
                'major' => 'Kesehatan Masyarakat',
                'level' => EducationLevel::BACHELOR,
                'phone' => '081355000001',
                'subdivision' => $subSdmkes,
                'tracking_code' => 'INT-20261101-DEMO01',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'nadia.peserta@dinkes.test',
                'name' => 'Nadia Putri Rahayu',
                'institution' => $its,
                'student_number' => '5026221015',
                'major' => 'Sistem Informasi',
                'level' => EducationLevel::BACHELOR,
                'phone' => '081355000002',
                'subdivision' => $subPpa,
                'tracking_code' => 'INT-20261101-DEMO02',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'bagas.peserta@dinkes.test',
                'name' => 'Bagas Adi Nugroho',
                'institution' => $poltekkes,
                'student_number' => 'P27833123011',
                'major' => 'Kesehatan Lingkungan',
                'level' => EducationLevel::DIPLOMA,
                'phone' => '081355000003',
                'subdivision' => $subSurvim,
                'tracking_code' => 'INT-20261101-DEMO03',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'aisyah.peserta@dinkes.test',
                'name' => 'Siti Aisyah',
                'institution' => $unesa,
                'student_number' => '22051204024',
                'major' => 'Teknik Informatika',
                'level' => EducationLevel::BACHELOR,
                'phone' => '081355000004',
                'subdivision' => $subSdmkes,
                'tracking_code' => 'INT-20261101-DEMO04',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'dimas.peserta@dinkes.test',
                'name' => 'Dimas Prakoso',
                'institution' => $smkn2,
                'student_number' => '0084512901',
                'major' => 'Rekayasa Perangkat Lunak',
                'level' => EducationLevel::HIGH_SCHOOL,
                'phone' => '081355000005',
                'subdivision' => $subPpa,
                'tracking_code' => 'INT-20261101-DEMO05',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'fajar.peserta@dinkes.test',
                'name' => 'Fajar Ramadhan',
                'institution' => $ub,
                'student_number' => '225150201111033',
                'major' => 'Teknik Informatika',
                'level' => EducationLevel::BACHELOR,
                'phone' => '081355000006',
                'subdivision' => $subSurvim,
                'tracking_code' => 'INT-20261101-DEMO06',
                'placement_status' => PlacementStatus::ACTIVE,
            ],
            [
                'email' => 'anisa.peserta@dinkes.test',
                'name' => 'Anisa Wulandari',
                'institution' => $unair,
                'student_number' => '102111133088',
                'major' => 'Epidemiologi',
                'level' => EducationLevel::BACHELOR,
                'phone' => '081355000007',
                'subdivision' => $subSdmkes,
                'tracking_code' => 'INT-20260901-DEMO07',
                'placement_status' => PlacementStatus::COMPLETED,
            ],
            [
                'email' => 'kevin.peserta@dinkes.test',
                'name' => 'Kevin Saputra',
                'institution' => $poltekkes,
                'student_number' => 'P27834022019',
                'major' => 'Analis Kesehatan',
                'level' => EducationLevel::DIPLOMA,
                'phone' => '081355000008',
                'subdivision' => $subSurvim,
                'tracking_code' => 'INT-20260901-DEMO08',
                'placement_status' => PlacementStatus::COMPLETED,
            ],
        ];

        $placements = [];
        foreach ($internSpecs as $spec) {
            $user = User::query()->updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => $password,
                    'role' => UserRole::INTERN,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $intern = Intern::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'institution_id' => $spec['institution']->id,
                    'institution_name' => $spec['institution']->name,
                    'student_number' => $spec['student_number'],
                    'major' => $spec['major'],
                    'education_level' => $spec['level'],
                    'phone' => $spec['phone'],
                    'address' => 'Surabaya, Jawa Timur',
                    'consented_at' => now()->subDays(20),
                ]
            );

            $isCompleted = $spec['placement_status'] === PlacementStatus::COMPLETED;
            $startDate = $isCompleted ? now()->subMonths(3)->startOfMonth() : now()->startOfMonth();
            $endDate = $isCompleted ? now()->subDays(5) : now()->addMonths(2)->endOfMonth();

            $application = Application::query()->firstOrCreate(
                ['tracking_code' => $spec['tracking_code']],
                [
                    'intern_id' => $intern->id,
                    'full_name' => $spec['name'],
                    'email' => $spec['email'],
                    'phone' => $spec['phone'],
                    'student_number' => $spec['student_number'],
                    'major' => $spec['major'],
                    'education_level' => $spec['level'],
                    'address' => 'Surabaya, Jawa Timur',
                    'institution_name' => $spec['institution']->name,
                    'institution_id' => $spec['institution']->id,
                    'preferred_subdivision_id' => $spec['subdivision']->id,
                    'requested_start_date' => $startDate->toDateString(),
                    'requested_end_date' => $endDate->toDateString(),
                    'cover_letter_path' => 'applications/'.strtolower($spec['tracking_code']).'.pdf',
                    'status' => ApplicationStatus::ACCEPTED,
                    'verified_by' => $hrAdmin->id,
                    'verified_at' => $startDate->copy()->subDays(5),
                ]
            );

            $supervisor = $supervisors[$spec['subdivision']->code];

            $placements[$spec['email']] = Placement::query()->updateOrCreate(
                ['application_id' => $application->id],
                [
                    'application_member_id' => $application->members()->where('is_leader', true)->value('id'),
                    'intern_id' => $intern->id,
                    'subdivision_id' => $spec['subdivision']->id,
                    'supervisor_id' => $supervisor->id,
                    'attendance_location_id' => $mainLocation->id,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'status' => $spec['placement_status'],
                ]
            );
        }

        // Add submitted and rejected examples for the SDMK application queue.
        Application::query()->firstOrCreate(
            ['tracking_code' => 'INT-20261125-SUBM01'],
            [
                'full_name' => 'Rizky Maulana',
                'email' => 'rizky.maulana@example.test',
                'phone' => '081355000091',
                'student_number' => '23051204077',
                'major' => 'Sistem Informasi',
                'education_level' => EducationLevel::BACHELOR,
                'address' => 'Sidoarjo, Jawa Timur',
                'institution_name' => $unesa->name,
                'institution_id' => $unesa->id,
                'preferred_subdivision_id' => $subPromkes->id,
                'requested_start_date' => now()->addWeeks(2)->toDateString(),
                'requested_end_date' => now()->addMonths(2)->addWeeks(2)->toDateString(),
                'cover_letter_path' => 'applications/int-20261125-subm01.pdf',
                'status' => ApplicationStatus::SUBMITTED,
            ]
        );

        $demoGroup = Application::query()->firstOrCreate(
            ['tracking_code' => 'INT-20261125-SUBM02'],
            [
                'full_name' => 'Dewi Kartika Sari',
                'email' => 'dewi.kartika@example.test',
                'phone' => '081355000092',
                'student_number' => '102311133045',
                'major' => 'Gizi',
                'education_level' => EducationLevel::BACHELOR,
                'address' => 'Gresik, Jawa Timur',
                'institution_name' => $unair->name,
                'institution_id' => $unair->id,
                'preferred_subdivision_id' => $subSdmkes->id,
                'requested_start_date' => now()->addWeeks(3)->toDateString(),
                'requested_end_date' => now()->addMonths(3)->toDateString(),
                'cover_letter_path' => 'applications/int-20261125-subm02.pdf',
                'cover_letter_number' => '042/PKL/DEMO',
                'cover_letter_date' => now()->subDay()->toDateString(),
                'cover_letter_signer_position' => 'Ketua Program Studi',
                'cover_letter_place' => 'Surabaya',
                'status' => ApplicationStatus::SUBMITTED,
            ]
        );

        if ($demoGroup->status === ApplicationStatus::SUBMITTED) {
            if ($demoGroup->cover_letter_number === null) {
                $demoGroup->update([
                    'cover_letter_number' => '042/PKL/DEMO',
                    'cover_letter_date' => now()->subDay()->toDateString(),
                    'cover_letter_signer_position' => 'Ketua Program Studi',
                    'cover_letter_place' => 'Surabaya',
                ]);
            }

            foreach (['Ayu Fitriani', 'Fajar Pratama', 'Nisa Rahmawati'] as $index => $name) {
                $demoGroup->members()->firstOrCreate(
                    ['email' => 'kelompok.'.($index + 1).'@example.test'],
                    [
                        'full_name' => $name,
                        'student_number' => '10231113305'.($index + 1),
                        'phone' => '08135500011'.($index + 1),
                        'major' => 'Gizi',
                        'education_level' => EducationLevel::BACHELOR,
                        'status' => ApplicationStatus::SUBMITTED,
                    ],
                );
            }
            if (! Storage::disk('local')->exists($demoGroup->cover_letter_path)) {
                $letter = Pdf::loadHTML('<h1>Surat Pengantar Magang</h1><p>Dokumen contoh '.config('app.name').'. Nomor 042/PKL/DEMO.</p>')->output();
                Storage::disk('local')->put($demoGroup->cover_letter_path, $letter);
            }
        }

        Application::query()->firstOrCreate(
            ['tracking_code' => 'INT-20261120-REJC01'],
            [
                'full_name' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@example.test',
                'phone' => '081355000093',
                'student_number' => '21081010019',
                'major' => 'Teknik Informatika',
                'education_level' => EducationLevel::BACHELOR,
                'address' => 'Surabaya, Jawa Timur',
                'institution_name' => $its->name,
                'institution_id' => $its->id,
                'preferred_subdivision_id' => $subPpa->id,
                'requested_start_date' => now()->addDays(5)->toDateString(),
                'requested_end_date' => now()->addMonth()->toDateString(),
                'cover_letter_path' => 'applications/int-20261120-rejc01.pdf',
                'status' => ApplicationStatus::REJECTED,
                'rejection_reason' => 'Surat pengantar belum ditandatangani pimpinan program studi.',
                'verified_by' => $hrAdmin->id,
                'verified_at' => now()->subDays(3),
            ]
        );

        // Populate attendance and correction examples for active placements.
        $rayhanPlacement = $placements['peserta@dinkes.test'];
        $nadiaPlacement = $placements['nadia.peserta@dinkes.test'];
        $bagasPlacement = $placements['bagas.peserta@dinkes.test'];
        $anisaPlacement = $placements['anisa.peserta@dinkes.test'];
        $kevinPlacement = $placements['kevin.peserta@dinkes.test'];

        $hendraUser = $supervisors['SDMKes']->user;
        $ratnaUser = $supervisors['Survim']->user;
        $budiUser = $supervisors['PPA']->user;

        $rayhanAttendanceRows = [
            [
                'date' => now()->subDays(4)->toDateString(),
                'status' => AttendanceStatus::PRESENT,
                'approval_status' => ApprovalStatus::AUTO,
                'check_in_at' => now()->subDays(4)->setTime(7, 48),
                'check_out_at' => now()->subDays(4)->setTime(16, 5),
                'distance' => 18,
                'approved_by' => null,
                'approved_at' => null,
                'note' => null,
            ],
            [
                'date' => now()->subDays(3)->toDateString(),
                'status' => AttendanceStatus::LATE,
                'approval_status' => ApprovalStatus::AUTO,
                'check_in_at' => now()->subDays(3)->setTime(8, 22),
                'check_out_at' => now()->subDays(3)->setTime(16, 10),
                'distance' => 24,
                'approved_by' => null,
                'approved_at' => null,
                'note' => 'Terlambat karena hujan deras.',
            ],
            [
                'date' => now()->subDays(2)->toDateString(),
                'status' => AttendanceStatus::OUTSIDERADIUS,
                'approval_status' => ApprovalStatus::APPROVED,
                'check_in_at' => now()->subDays(2)->setTime(7, 55),
                'check_out_at' => now()->subDays(2)->setTime(16, 0),
                'distance' => 310,
                'approved_by' => $hendraUser->id,
                'approved_at' => now()->subDays(2)->setTime(10, 0),
                'note' => 'Pendampingan kegiatan posyandu di Puskesmas Ketintang.',
            ],
            [
                'date' => now()->subDay()->toDateString(),
                'status' => AttendanceStatus::OUTSIDERADIUS,
                'approval_status' => ApprovalStatus::PENDING,
                'check_in_at' => now()->subDay()->setTime(7, 58),
                'check_out_at' => null,
                'distance' => 245,
                'approved_by' => null,
                'approved_at' => null,
                'note' => 'Rapat koordinasi di Bappeda Jatim.',
            ],
            [
                'date' => now()->toDateString(),
                'status' => AttendanceStatus::PRESENT,
                'approval_status' => ApprovalStatus::AUTO,
                'check_in_at' => now()->setTime(7, 52),
                'check_out_at' => null,
                'distance' => 15,
                'approved_by' => null,
                'approved_at' => null,
                'note' => null,
            ],
        ];

        $rayhanLateAttendance = null;
        foreach ($rayhanAttendanceRows as $row) {
            $att = Attendance::query()
                ->where('placement_id', $rayhanPlacement->id)
                ->whereDate('date', $row['date'])
                ->first();

            $attAttributes = [
                'check_in_at' => $row['check_in_at'],
                'check_out_at' => $row['check_out_at'],
                'check_in_photo' => 'attendances/demo-in.jpg',
                'check_out_photo' => $row['check_out_at'] ? 'attendances/demo-out.jpg' : null,
                'check_in_latitude' => -7.3198700,
                'check_in_longitude' => 112.7327000,
                'check_out_latitude' => $row['check_out_at'] ? -7.3198750 : null,
                'check_out_longitude' => $row['check_out_at'] ? 112.7327050 : null,
                'check_in_distance_m' => $row['distance'],
                'check_out_distance_m' => $row['check_out_at'] ? 20 : null,
                'radius_snapshot_m' => 100,
                'status' => $row['status'],
                'approval_status' => $row['approval_status'],
                'approved_by' => $row['approved_by'],
                'approved_at' => $row['approved_at'],
                'note' => $row['note'],
                'is_suspect_gps' => false,
            ];

            if ($att !== null) {
                $att->update($attAttributes);
            } else {
                $att = Attendance::query()->create(array_merge([
                    'placement_id' => $rayhanPlacement->id,
                    'date' => $row['date'],
                ], $attAttributes));
            }

            if ($row['status'] === AttendanceStatus::LATE) {
                $rayhanLateAttendance = $att;
            }
        }

        if ($rayhanLateAttendance !== null) {
            AttendanceCorrection::query()->firstOrCreate(
                [
                    'attendance_id' => $rayhanLateAttendance->id,
                    'status' => ApprovalStatus::PENDING,
                ],
                [
                    'reason' => 'Sudah berada di area kantor pukul 07:55 namun kendala jaringan saat unggah foto.',
                    'proposed_check_in_at' => now()->subDays(3)->setTime(7, 55),
                    'proposed_check_out_at' => now()->subDays(3)->setTime(16, 10),
                ]
            );
        }

        // Populate attendance for completed placements to support historical views.
        foreach ([$anisaPlacement, $kevinPlacement] as $completedPlacement) {
            $dates = $completedPlacement->is($kevinPlacement)
                ? CarbonPeriod::create($completedPlacement->start_date, $completedPlacement->end_date)->filter(/** Keep weekdays in the completed placement period. */ fn ($date) => $date->isWeekday())
                : collect(range(1, 3))->map(/** Build sample dates relative to the placement start. */ fn (int $day) => $completedPlacement->start_date->copy()->addDays($day));
            foreach ($dates as $attDate) {
                $existingAtt = Attendance::query()
                    ->where('placement_id', $completedPlacement->id)
                    ->whereDate('date', $attDate->toDateString())
                    ->first();

                $completedAttAttributes = [
                    'check_in_at' => $attDate->copy()->setTime(7, 45),
                    'check_out_at' => $attDate->copy()->setTime(16, 0),
                    'check_in_photo' => 'attendances/demo-in.jpg',
                    'check_out_photo' => 'attendances/demo-out.jpg',
                    'check_in_latitude' => -7.3198700,
                    'check_in_longitude' => 112.7327000,
                    'check_out_latitude' => -7.3198700,
                    'check_out_longitude' => 112.7327000,
                    'check_in_distance_m' => 12,
                    'check_out_distance_m' => 14,
                    'radius_snapshot_m' => 100,
                    'status' => AttendanceStatus::PRESENT,
                    'approval_status' => ApprovalStatus::AUTO,
                ];

                if ($existingAtt !== null) {
                    $existingAtt->update($completedAttAttributes);
                } else {
                    Attendance::query()->create(array_merge([
                        'placement_id' => $completedPlacement->id,
                        'date' => $attDate->toDateString(),
                    ], $completedAttAttributes));
                }
            }
        }

        // Populate permission and sick leave examples for supervisor decisions.
        if (! LeaveRequest::query()->where('placement_id', $rayhanPlacement->id)->whereDate('start_date', now()->addDays(3)->toDateString())->exists()) {
            LeaveRequest::query()->create([
                'placement_id' => $rayhanPlacement->id,
                'start_date' => now()->addDays(3)->toDateString(),
                'type' => LeaveType::PERMISSION,
                'end_date' => now()->addDays(3)->toDateString(),
                'reason' => 'Menghadiri seminar proposal tugas akhir di Universitas Airlangga.',
                'attachment_path' => 'leaves/rayhan-izin-sempro.pdf',
                'status' => ApprovalStatus::PENDING,
            ]);
        }

        if (! LeaveRequest::query()->where('placement_id', $nadiaPlacement->id)->whereDate('start_date', now()->subDays(5)->toDateString())->exists()) {
            LeaveRequest::query()->create([
                'placement_id' => $nadiaPlacement->id,
                'start_date' => now()->subDays(5)->toDateString(),
                'type' => LeaveType::SICK,
                'end_date' => now()->subDays(5)->toDateString(),
                'reason' => 'Demam dan flu berat, melampirkan surat keterangan dokter.',
                'attachment_path' => 'leaves/nadia-surat-dokter.pdf',
                'status' => ApprovalStatus::APPROVED,
                'processed_by' => $budiUser->id,
                'processed_at' => now()->subDays(4),
                'note' => 'Semoga lekas sembuh.',
            ]);
        }

        // Seed projects, project memberships, tasks and task comments.
        $projectSdm = Project::query()->updateOrCreate(
            ['name' => 'Pemutakhiran Data SDM Kesehatan Jatim'],
            [
                'subdivision_id' => $subSdmkes->id,
                'created_by' => $hendraUser->id,
                'description' => 'Rekapitulasi dan validasi data tenaga kesehatan fasilitas layanan primer Jawa Timur.',
                'start_date' => now()->startOfMonth()->toDateString(),
                'due_date' => now()->addMonth()->endOfMonth()->toDateString(),
                'status' => ProjectStatus::ONGOING,
            ]
        );

        $projectSurvim = Project::query()->updateOrCreate(
            ['name' => 'Digitalisasi Rekap Imunisasi Kabupaten/Kota'],
            [
                'subdivision_id' => $subSurvim->id,
                'created_by' => $ratnaUser->id,
                'description' => 'Penyusunan dashboard mingguan cakupan imunisasi dasar lengkap.',
                'start_date' => now()->startOfMonth()->toDateString(),
                'due_date' => now()->addMonth()->endOfMonth()->toDateString(),
                'status' => ProjectStatus::ONGOING,
            ]
        );

        ProjectMember::query()->firstOrCreate([
            'project_id' => $projectSdm->id,
            'placement_id' => $rayhanPlacement->id,
        ]);
        ProjectMember::query()->firstOrCreate([
            'project_id' => $projectSdm->id,
            'placement_id' => $placements['aisyah.peserta@dinkes.test']->id,
        ]);
        ProjectMember::query()->firstOrCreate([
            'project_id' => $projectSurvim->id,
            'placement_id' => $bagasPlacement->id,
        ]);
        ProjectMember::query()->firstOrCreate([
            'project_id' => $projectSurvim->id,
            'placement_id' => $placements['fajar.peserta@dinkes.test']->id,
        ]);

        $task1 = Task::query()->updateOrCreate(
            [
                'project_id' => $projectSdm->id,
                'title' => 'Rekap data tenaga kesehatan Puskesmas Surabaya',
            ],
            [
                'assigned_to' => $rayhanPlacement->id,
                'description' => 'Bersihkan dan verifikasi NIK serta STR tenaga medis dari spreadsheet triwulan berjalan.',
                'priority' => Priority::HIGH,
                'status' => TaskStatus::DOING,
                'due_date' => now()->addDays(4)->toDateString(),
                'progress' => 65,
            ]
        );

        if (! $projectSdm->tracking_url) {
            $projectSdm->update(['tracking_url' => 'https://example.test/simagang/tracking']);
        }
        $task1->links()->firstOrCreate(
            ['url' => 'https://example.test/simagang/referensi', 'added_by' => $hendraUser->id],
            ['label' => 'Referensi tugas demo'],
        );

        $task2 = Task::query()->updateOrCreate(
            [
                'project_id' => $projectSdm->id,
                'title' => 'Susun ringkasan distribusi bidan desa',
            ],
            [
                'assigned_to' => $rayhanPlacement->id,
                'description' => 'Buat tabel ringkasan per kabupaten/kota untuk rapat evaluasi.',
                'priority' => Priority::MEDIUM,
                'status' => TaskStatus::REVIEW,
                'due_date' => now()->addDays(2)->toDateString(),
                'progress' => 95,
            ]
        );

        Task::query()->updateOrCreate(
            [
                'project_id' => $projectSurvim->id,
                'title' => 'Normalisasi dataset cakupan imunisasi',
            ],
            [
                'assigned_to' => $bagasPlacement->id,
                'description' => 'Gabungkan laporan bulanan dari 38 dinas kesehatan kab/kota.',
                'priority' => Priority::HIGH,
                'status' => TaskStatus::DONE,
                'due_date' => now()->subDays(1)->toDateString(),
                'progress' => 100,
                'completed_at' => now()->subDays(1),
            ]
        );

        TaskComment::query()->firstOrCreate(
            [
                'task_id' => $task1->id,
                'user_id' => $hendraUser->id,
                'body' => 'Prioritaskan validasi data puskesmas wilayah Surabaya Selatan terlebih dahulu.',
            ]
        );

        TaskComment::query()->firstOrCreate(
            [
                'task_id' => $task1->id,
                'user_id' => $rayhanPlacement->intern->user_id,
                'body' => 'Siap dokter, 12 dari 18 puskesmas sudah terverifikasi dan diunggah ke folder kerja.',
            ]
        );

        // Seed daily placement activity logs for validation views.
        $activityLogSpecs = [
            [
                'date' => now()->subDays(2)->toDateString(),
                'start_time' => '08:30:00',
                'data' => [
                    'task_id' => $task2->id,
                    'end_time' => '12:00:00',
                    'description' => 'Mengolah data distribusi bidan desa dari 38 kabupaten/kota.',
                    'status' => ActivityLogStatus::APPROVED,
                    'supervisor_note' => 'Data sudah rapi dan sesuai format.',
                    'validated_by' => $hendraUser->id,
                    'validated_at' => now()->subDay(),
                ],
            ],
            [
                'date' => now()->subDay()->toDateString(),
                'start_time' => '09:00:00',
                'data' => [
                    'task_id' => $task1->id,
                    'end_time' => '15:30:00',
                    'description' => 'Validasi silang STR tenaga kesehatan Puskesmas Surabaya Selatan.',
                    'status' => ActivityLogStatus::SUBMITTED,
                ],
            ],
            [
                'date' => now()->toDateString(),
                'start_time' => '08:15:00',
                'data' => [
                    'task_id' => $task1->id,
                    'end_time' => '11:30:00',
                    'description' => 'Menyusun draf temuan ketidaksesuaian data registrasi SDMK.',
                    'status' => ActivityLogStatus::DRAFT,
                ],
            ],
        ];

        foreach ($activityLogSpecs as $logSpec) {
            $exists = ActivityLog::query()
                ->where('placement_id', $rayhanPlacement->id)
                ->whereDate('date', $logSpec['date'])
                ->where('start_time', $logSpec['start_time'])
                ->exists();

            if (! $exists) {
                ActivityLog::query()->create(array_merge([
                    'placement_id' => $rayhanPlacement->id,
                    'date' => $logSpec['date'],
                    'start_time' => $logSpec['start_time'],
                ], $logSpec['data']));
            }
        }

        // Seed final report versions and review outcomes.
        FinalReport::query()->updateOrCreate(
            [
                'placement_id' => $anisaPlacement->id,
                'version' => 1,
            ],
            [
                'file_path' => 'final-reports/anisa-laporan-akhir-v1.pdf',
                'status' => FinalReportStatus::REVISION,
                'revision_note' => 'Mohon tambahkan grafik tren cakupan imunisasi pada Bab IV.',
                'submitted_at' => now()->subDays(12),
                'reviewed_by' => $hendraUser->id,
                'reviewed_at' => now()->subDays(10),
            ]
        );

        FinalReport::query()->updateOrCreate(
            [
                'placement_id' => $anisaPlacement->id,
                'version' => 2,
            ],
            [
                'file_path' => 'final-reports/anisa-laporan-akhir-v2.pdf',
                'status' => FinalReportStatus::APPROVED,
                'revision_note' => null,
                'submitted_at' => now()->subDays(8),
                'reviewed_by' => $hendraUser->id,
                'reviewed_at' => now()->subDays(7),
            ]
        );

        FinalReport::query()->updateOrCreate(
            [
                'placement_id' => $kevinPlacement->id,
                'version' => 1,
            ],
            [
                'file_path' => 'final-reports/kevin-laporan-akhir-v1.pdf',
                'status' => FinalReportStatus::APPROVED,
                'submitted_at' => now()->subDays(6),
                'reviewed_by' => $ratnaUser->id,
                'reviewed_at' => now()->subDays(5),
            ]
        );

        FinalReport::query()->updateOrCreate(
            [
                'placement_id' => $rayhanPlacement->id,
                'version' => 1,
            ],
            [
                'file_path' => 'final-reports/rayhan-draf-laporan-v1.pdf',
                'status' => FinalReportStatus::SUBMITTED,
                'submitted_at' => now()->subHours(3),
            ]
        );

        // Provide a printable logbook while retaining Kevin's empty-state example.
        ActivityLog::query()->firstOrCreate(
            [
                'placement_id' => $anisaPlacement->id,
                'description' => 'Menyusun rekapitulasi data surveilans mingguan.',
            ],
            [
                'date' => $anisaPlacement->start_date,
                'status' => ActivityLogStatus::APPROVED,
                'validated_by' => $anisaPlacement->supervisor->user_id,
                'validated_at' => $anisaPlacement->start_date->copy()->setTime(16, 0),
            ]
        );

        // Seed evaluations and their component scores.
        $components = GradeComponent::query()->active()->ordered()->get();

        $anisaEvaluation = Evaluation::query()->firstOrCreate(
            ['placement_id' => $anisaPlacement->id],
            [
                'final_score' => 90.25,
                'evaluated_by' => $hendraUser->id,
                'locked_at' => now()->subDays(6),
                'locked_by' => $hendraUser->id,
            ]
        );

        $anisaScores = [92.00, 90.00, 88.00, 91.00, 90.00];
        foreach ($components as $idx => $component) {
            EvaluationDetail::query()->updateOrCreate(
                [
                    'evaluation_id' => $anisaEvaluation->id,
                    'grade_component_id' => $component->id,
                ],
                [
                    'score' => $anisaScores[$idx] ?? 88.00,
                    'weight_snapshot' => $component->weight,
                ]
            );
        }

        $kevinEvaluation = Evaluation::query()->firstOrCreate(
            ['placement_id' => $kevinPlacement->id],
            [
                'final_score' => 86.75,
                'evaluated_by' => $ratnaUser->id,
                'locked_at' => now()->subDays(4),
                'locked_by' => $ratnaUser->id,
            ]
        );

        $kevinScores = [88.00, 86.00, 85.00, 88.00, 87.00];
        foreach ($components as $idx => $component) {
            EvaluationDetail::query()->updateOrCreate(
                [
                    'evaluation_id' => $kevinEvaluation->id,
                    'grade_component_id' => $component->id,
                ],
                [
                    'score' => $kevinScores[$idx] ?? 85.00,
                    'weight_snapshot' => $component->weight,
                ]
            );
        }

        $rayhanPlacement->finalReportProducts()->firstOrCreate(
            ['title' => 'Contoh hasil produk'],
            ['type' => 'link', 'url' => 'https://example.test/simagang/hasil-produk', 'sort_order' => 1],
        );

        $currentYear = (int) now()->year;
        $anisaCertificate = Certificate::query()->firstOrCreate(
            ['placement_id' => $anisaPlacement->id],
            [
                'number' => "400.7/123/102.1/{$currentYear}",
                'verification_code' => (string) Str::ulid(),
                'printed_name' => 'Anisa Wulandari',
                'status' => CertificateStatus::ISSUED,
                'issued_by' => $hrAdmin->id,
                'issue_date' => now()->subDays(3)->toDateString(),
                'issued_at' => now()->subDays(3),
                'file_path' => 'certificates/sertifikat-anisa-wulandari.pdf',
            ]
        );
        if ($anisaCertificate->status === CertificateStatus::ISSUED && $anisaCertificate->file_path
            && ! Storage::disk('local')->exists($anisaCertificate->file_path)) {
            Storage::disk('local')->put($anisaCertificate->file_path, app(CertificatePdfService::class)->render($anisaCertificate));
        }

        $kevinCertificate = Certificate::query()->firstOrCreate(
            ['placement_id' => $kevinPlacement->id],
            [
                'number' => null,
                'verification_code' => (string) Str::ulid(),
                'printed_name' => 'Kevin Saputra',
                'status' => CertificateStatus::Draft,
            ]
        );
        if ($kevinCertificate->status === CertificateStatus::Draft && ! $kevinCertificate->draft_path) {
            app(CertificateWorkflowService::class)->createDraft($kevinPlacement, $hrAdmin, regenerate: true);
        }

        $settings = app(SettingService::class);
        $letterDemo = [
            'letter_signer_position' => 'Kepala Dinas Kesehatan Provinsi Jawa Timur (Demo)',
            'letter_signer_name' => 'dr. Nirmala Putri (Demo)',
            'letter_signer_rank' => 'Penata Tingkat I (Demo)',
            'letter_signer_nip' => '000000000000000000',
            'letter_contact_name' => 'SDMK '.config('app.name').' (Demo)',
            'letter_contact_phone' => '031-0000000',
        ];
        foreach ($letterDemo as $key => $value) {
            if (blank($settings->getString($key))) {
                $settings->set($key, $value);
            }
        }
        app(AcceptanceLetterService::class)->generate($rayhanPlacement->application_id, $hrAdmin->id);

        if ($anisaCertificate->wasRecentlyCreated) {
            AuditLog::query()->create([
                'action' => 'certificate_issued',
                'table_name' => 'certificates',
                'record_id' => $anisaCertificate->id,
                'user_id' => $hrAdmin->id,
                'old_values' => ['status' => 'draft'],
                'new_values' => ['status' => 'issued', 'number' => $anisaCertificate->number],
            ]);
        }
    }
}
