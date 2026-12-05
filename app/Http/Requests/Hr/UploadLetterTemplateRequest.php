<?php

namespace App\Http\Requests\Hr;

use App\Models\AcceptanceLetter;
use Illuminate\Foundation\Http\FormRequest;

class UploadLetterTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    public function rules(): array
    {
        return ['template' => ['required', 'file', 'extensions:docx', 'max:5120']];
    }

    public function messages(): array
    {
        return [
            'template.required' => 'Pilih template surat Word.',
            'template.extensions' => 'Template harus berupa berkas .docx.',
            'template.max' => 'Ukuran template maksimal 5 MB.',
        ];
    }
}
