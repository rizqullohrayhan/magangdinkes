<?php

namespace App\Http\Requests\Hr;

use App\Models\AcceptanceLetter;
use Illuminate\Foundation\Http\FormRequest;

/** Validates the SDMK acceptance letter template upload. */
class UploadLetterTemplateRequest extends FormRequest
{
    /**
     * Use AcceptanceLetterPolicy manage for the letter model.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    /**
     * Require a file with a DOCX extension up to 5 MiB. LetterTemplateService inspects the package
     * structure and placeholders.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['template' => ['required', 'file', 'extensions:docx', 'max:5120']];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'template.required' => 'Pilih template surat Word.',
            'template.extensions' => 'Template harus berupa berkas .docx.',
            'template.max' => 'Ukuran template maksimal 5 MB.',
        ];
    }
}
