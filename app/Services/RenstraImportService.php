<?php

namespace App\Services;

use App\Models\RenstraItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Imports validated Renstra rows through Eloquent so each new record is audited. */
class RenstraImportService
{
    public const RULES = [
        'code' => ['nullable', 'string', 'max:50'],
        'program_name' => ['required', 'string', 'max:5000'],
        'indicator' => ['required', 'string', 'max:5000'],
        'is_active' => ['required', 'boolean'],
    ];

    /**
     * Validate the complete upload before inserting unseen code, program and indicator combinations.
     * Existing entries retain their status and project links.
     *
     * @param UploadedFile $file Validated temporary spreadsheet upload.
     * @return array{created: int, skipped: int}
     * @throws ValidationException If the upload or a row is invalid.
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->validateRows((new MasterDataSpreadsheet)->rows($file, array_keys(self::RULES), 'renstra_file'));

        return DB::transaction(/** Serialize the duplicate check and audited inserts. */ function () use ($rows): array {
            $existing = [];
            foreach (RenstraItem::query()->select(['code', 'program_name', 'indicator'])->lockForUpdate()->cursor() as $item) {
                $existing[$this->key($item->getAttributes())] = true;
            }

            $created = 0;
            foreach ($rows as $row) {
                $key = $this->key($row);
                if (isset($existing[$key])) {
                    continue;
                }

                RenstraItem::query()->create($row);
                $existing[$key] = true;
                $created++;
            }

            return ['created' => $created, 'skipped' => count($rows) - $created];
        }, 3);
    }

    /**
     * Validate Renstra fields before writing.
     *
     * @param iterable<int, array> $source Spreadsheet fields keyed by row number.
     * @return list<array<string, string|null>>
     * @throws ValidationException If the header or a data row is invalid.
     */
    private function validateRows(iterable $source): array
    {
        $rows = [];
        foreach ($source as $record => $row) {
            $row['code'] = $row['code'] === '' ? null : $row['code'];
            $row['is_active'] = $row['is_active'] === '' ? '1' : $row['is_active'];
            $validator = Validator::make($row, self::RULES, [], [
                'code' => 'kode', 'program_name' => 'nama program/kegiatan/subkegiatan',
                'indicator' => 'indikator', 'is_active' => 'status aktif (1 atau 0)',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['renstra_file' => "Baris {$record}. ".$validator->errors()->first()]);
            }

            $rows[] = $validator->validated();
        }

        return $rows;
    }

    /**
     * Match the exact trimmed code, program and indicator independently of status.
     *
     * @param array<string, mixed> $row Existing or incoming Renstra attributes.
     * @return string
     */
    private function key(array $row): string
    {
        return hash('sha256', serialize([trim($row['code'] ?? ''), trim($row['program_name']), trim($row['indicator'])]));
    }
}
