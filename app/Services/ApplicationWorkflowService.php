<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\ApplicationAcceptedNotification;
use App\Notifications\ApplicationRejectedNotification;
use App\Notifications\ApplicationSubmittedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicationWorkflowService
{
    public function __construct(
        private readonly SubdivisionQuotaService $quotas,
        private readonly AuditLogger $auditLogger,
    ) {}

    /** @param array<string, mixed> $data */
    public function submit(array $data, UploadedFile $coverLetter): Application
    {
        $path = $coverLetter->store('application-letters', 'local');

        try {
            return DB::transaction(function () use ($data, $path): Application {
                $duplicate = Application::query()
                    ->submitted()
                    ->whereRaw('LOWER(email) = ?', [Str::lower($data['email'])])
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'email' => 'Email masih memiliki pengajuan yang menunggu verifikasi.',
                    ]);
                }

                $institution = ! empty($data['institution_id'])
                    ? Institution::query()->findOrFail($data['institution_id'])
                    : null;
                $subdivision = Subdivision::query()->active()
                    ->whereHas('division', fn ($query) => $query->active())
                    ->find($data['preferred_subdivision_id']);

                if ($subdivision === null) {
                    throw ValidationException::withMessages([
                        'preferred_subdivision_id' => 'Sub-bidang yang dipilih sedang tidak aktif.',
                    ]);
                }

                $application = Application::query()->create([
                    'full_name' => $data['full_name'],
                    'email' => Str::lower($data['email']),
                    'phone' => $data['phone'],
                    'student_number' => $data['student_number'],
                    'major' => $data['major'],
                    'education_level' => $data['education_level'],
                    'address' => $data['address'],
                    'institution_id' => $institution?->id,
                    'institution_name' => $institution?->name ?? $data['institution_name'],
                    'preferred_subdivision_id' => $data['preferred_subdivision_id'],
                    'requested_start_date' => $data['requested_start_date'],
                    'requested_end_date' => $data['requested_end_date'],
                    'cover_letter_path' => $path,
                    'status' => ApplicationStatus::SUBMITTED,
                ]);

                $application->histories()->latest('id')->firstOrFail()->update([
                    'note' => 'Pengajuan dikirim dan persetujuan pemrosesan data pribadi diberikan.',
                ]);

                Notification::route('mail', $application->email)
                    ->notify(new ApplicationSubmittedNotification($application->tracking_code, $application->full_name));

                return $application;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function reject(Application $application, string $reason): Application
    {
        return DB::transaction(function () use ($application, $reason): Application {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $this->ensurePending($application);

            $application->update([
                'status' => ApplicationStatus::REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
            $application->histories()->create([
                'status' => ApplicationStatus::REJECTED,
                'rejection_reason' => $reason,
                'note' => 'Pengajuan ditolak oleh SDMK.',
            ]);

            $this->auditLogger->log('application_rejected', 'applications', $application->id,
                ['status' => ApplicationStatus::SUBMITTED->value],
                ['status' => ApplicationStatus::REJECTED->value, 'reason' => $reason],
                auth()->id());

            Notification::route('mail', $application->email)
                ->notify(new ApplicationRejectedNotification($application->tracking_code, $reason));

            return $application->fresh(['histories']);
        });
    }

    /** @param array{subdivision_id:int, supervisor_id:int, attendance_location_id:int, start_date:string, end_date:string} $data
     * @return array{application: Application, placement: Placement, intern: Intern}
     */
    public function accept(Application $application, array $data): array
    {
        return DB::transaction(function () use ($application, $data): array {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $this->ensurePending($application);
            $this->validatePlacementResources($data);
            $this->quotas->assertAvailable($data['subdivision_id'], $data['start_date'], $data['end_date']);

            if (User::query()->where('email', $application->email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'Email pemohon sudah terdaftar pada akun SIMAGANG lain.',
                ]);
            }

            $passwordRaw = Str::random(10);

            $user = User::query()->create([
                'name' => $application->full_name,
                'email' => $application->email,
                'password' => $passwordRaw,
                'role' => UserRole::INTERN,
                'is_active' => true,
            ]);

            $consentAt = $application->histories()->oldest('created_at')->value('created_at') ?? now();
            $intern = Intern::query()->create([
                'user_id' => $user->id,
                'institution_id' => $application->institution_id,
                'institution_name' => $application->institution_name,
                'student_number' => $application->student_number,
                'major' => $application->major,
                'education_level' => $application->education_level,
                'phone' => $application->phone,
                'address' => $application->address,
                'consented_at' => $consentAt,
            ]);

            $application->update([
                'intern_id' => $intern->id,
                'status' => ApplicationStatus::ACCEPTED,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
            $application->histories()->create([
                'status' => ApplicationStatus::ACCEPTED,
                'note' => 'Pengajuan diterima dan penempatan dibuat.',
            ]);

            $placement = Placement::query()->create([
                'application_id' => $application->id,
                'intern_id' => $intern->id,
                'subdivision_id' => $data['subdivision_id'],
                'supervisor_id' => $data['supervisor_id'],
                'attendance_location_id' => $data['attendance_location_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => PlacementStatus::ACTIVE,
            ]);

            // $token = Password::createToken($user);
            Notification::route('mail', $user->email)
                ->notify(new ApplicationAcceptedNotification($application->tracking_code, $user->email, $user->name, $placement->subdivision, $passwordRaw));
            // $user->sendPasswordResetNotification($token);

            $this->auditLogger->log('application_accepted', 'applications', $application->id,
                ['status' => ApplicationStatus::SUBMITTED->value],
                ['status' => ApplicationStatus::ACCEPTED->value, 'intern_id' => $intern->id, 'placement_id' => $placement->id],
                auth()->id());

            return [
                'application' => $application->fresh(['histories', 'intern']),
                'placement' => $placement->fresh(['subdivision', 'supervisor.user', 'attendanceLocation']),
                'intern' => $intern->fresh(),
            ];
        });
    }

    public function updatePlacement(Placement $placement, array $data): Placement
    {
        return DB::transaction(function () use ($placement, $data): Placement {
            $placement = Placement::query()->lockForUpdate()->findOrFail($placement->id);
            $this->validatePlacementResources($data);

            if ($placement->status === PlacementStatus::ACTIVE) {
                $this->quotas->assertAvailable($data['subdivision_id'], $data['start_date'], $data['end_date'], $placement->id);
            }

            $placement->update($data);

            return $placement->fresh(['application', 'intern.user', 'subdivision.division', 'supervisor.user', 'attendanceLocation']);
        });
    }

    public function cancelPlacement(Placement $placement): Placement
    {
        return DB::transaction(function () use ($placement): Placement {
            $placement = Placement::query()->lockForUpdate()->findOrFail($placement->id);
            $placement->update(['status' => PlacementStatus::CANCELLED]);

            return $placement;
        });
    }

    /** @param array<string, mixed> $data */
    private function validatePlacementResources(array $data): void
    {
        $subdivision = Subdivision::query()->active()->find($data['subdivision_id']);
        $supervisor = Supervisor::query()->find($data['supervisor_id']);
        $location = AttendanceLocation::query()->active()->find($data['attendance_location_id']);

        if ($subdivision === null || $supervisor === null || $supervisor->subdivision_id !== $subdivision->id) {
            throw ValidationException::withMessages(['supervisor_id' => __('terms.supervisor').' harus aktif dan bertugas di sub-bidang penempatan.']);
        }

        if ($location === null || ($location->subdivision_id !== null && $location->subdivision_id !== $subdivision->id)) {
            throw ValidationException::withMessages(['attendance_location_id' => 'Lokasi presensi harus aktif dan sesuai dengan sub-bidang penempatan.']);
        }
    }

    private function ensurePending(Application $application): void
    {
        if ($application->status !== ApplicationStatus::SUBMITTED) {
            throw ValidationException::withMessages(['application' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }
    }
}
