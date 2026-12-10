<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Imports new Pembimbing accounts through the existing master data creation flow. */
class SupervisorImportService
{
    public const RULES = [
        ...MasterDataService::SUPERVISOR_FIELDS,
        'subdivision_code' => ['nullable', 'string', 'max:20'],
    ];

    /**
     * Bind the shared spreadsheet reader and account creation workflow.
     *
     * @param MasterDataSpreadsheet $spreadsheet Reader for validated uploaded files.
     * @param MasterDataService $masterData Transactional master data mutations.
     */
    public function __construct(
        private readonly MasterDataSpreadsheet $spreadsheet,
        private readonly MasterDataService $masterData,
    ) {}

    /**
     * Validate the complete upload, resolve active sub-bidang codes and create remaining accounts atomically.
     * Skip existing Pembimbing emails. Reject email conflicts with other roles or deleted accounts.
     *
     * @param UploadedFile $file Validated temporary CSV or XLSX upload.
     * @return array{created: int, skipped: int}
     * @throws ValidationException If a row or account reference is invalid.
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->validatedRows($file);

        return DB::transaction(/** Resolve references and create every new account as one batch. */ function () use ($rows): array {
            $users = User::withTrashed()
                ->whereIn(DB::raw('LOWER(email)'), array_unique(array_column($rows, 'email')))
                ->get(['id', 'email', 'role', 'deleted_at'])
                ->keyBy(static fn (User $user): string => mb_strtolower($user->email));
            $codes = array_unique(array_filter(array_column($rows, 'subdivision_code'), static fn (?string $code): bool => $code !== null));
            $subdivisions = Subdivision::query()->active()
                ->whereIn(DB::raw('LOWER(code)'), $codes)
                ->lockForUpdate()->get(['id', 'code'])
                ->groupBy(static fn (Subdivision $subdivision): string => mb_strtolower($subdivision->code));

            $newAccounts = [];
            foreach ($rows as $record => $row) {
                $code = $row['subdivision_code'];
                $matches = $code === null ? null : $subdivisions->get($code);
                if ($code !== null && $matches?->count() !== 1) {
                    throw ValidationException::withMessages([
                        'supervisor_file' => "Baris {$record}. Kode harus merujuk ke tepat satu sub-bidang aktif.",
                    ]);
                }

                $user = $users->get($row['email']);
                if ($user !== null && ($user->trashed() || $user->role !== UserRole::SUPERVISOR)) {
                    throw ValidationException::withMessages([
                        'supervisor_file' => "Baris {$record}. Email sudah terdaftar pada akun lain atau akun yang telah dihapus.",
                    ]);
                }
                if ($user !== null || isset($newAccounts[$row['email']])) {
                    continue;
                }

                unset($row['subdivision_code']);
                $newAccounts[$row['email']] = ['record' => $record, 'data' => [...$row, 'subdivision_id' => $matches?->first()->id]];
            }

            foreach ($newAccounts as ['record' => $record, 'data' => $data]) {
                try {
                    $this->masterData->create('supervisors', $data, deferSetup: true);
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages([
                        'supervisor_file' => "Baris {$record}. Email baru saja digunakan. Periksa data lalu ulangi impor.",
                    ]);
                }
            }

            return ['created' => count($newAccounts), 'skipped' => count($rows) - count($newAccounts)];
        }, 3);
    }

    /**
     * Validate field lengths and normalize optional values, lookup codes and email addresses.
     *
     * @param UploadedFile $file Validated temporary CSV or XLSX upload.
     * @return array<int, array<string, string|null>>
     * @throws ValidationException If a worksheet row fails validation.
     */
    private function validatedRows(UploadedFile $file): array
    {
        $rows = [];
        foreach ($this->spreadsheet->rows($file, array_keys(self::RULES), 'supervisor_file') as $record => $row) {
            $row = array_map(static fn (string $value): ?string => $value === '' ? null : $value, $row);
            $validator = Validator::make($row, self::RULES, [], [
                'name' => 'nama', 'email' => 'email', 'employee_number' => 'NIP',
                'position' => 'jabatan', 'phone' => 'nomor HP', 'subdivision_code' => 'kode sub-bidang',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['supervisor_file' => "Baris {$record}. ".$validator->errors()->first()]);
            }
            $rows[$record] = [
                ...$validator->validated(),
                'email' => mb_strtolower($row['email']),
                'subdivision_code' => $row['subdivision_code'] === null ? null : mb_strtolower($row['subdivision_code']),
            ];
        }

        return $rows;
    }
}
