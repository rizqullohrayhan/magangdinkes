<?php

namespace App\Http\Requests\Hr;

use App\Services\MasterDataService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Authorizes and validates a temporary master data spreadsheet upload. */
class ImportMasterDataRequest extends FormRequest
{
    /**
     * Require master data management access.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', MasterDataService::class) ?? false;
    }

    /**
     * Accept CSV and XLSX files up to 2 MiB for synchronous import.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $field = $this->uploadField();
        $file = $this->file($field);
        $mimes = $file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) === 'xlsx'
            ? 'mimes:xlsx,zip'
            : 'mimes:csv,txt';

        return [$field => ['required', 'file', 'extensions:csv,xlsx', $mimes, 'max:2048']];
    }

    /**
     * Explain unsupported file extensions in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [$this->uploadField().'.extensions' => 'Pilih berkas berekstensi .csv atau .xlsx.'];
    }

    /**
     * Name the upload field in Indonesian validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [$this->uploadField() => 'berkas impor'];
    }

    /**
     * Return the upload field for the requested master data import.
     *
     * @return string
     */
    private function uploadField(): string
    {
        return $this->routeIs('hr.master.supervisors.import') ? 'supervisor_file' : 'renstra_file';
    }
}
