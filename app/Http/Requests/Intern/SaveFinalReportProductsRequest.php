<?php

namespace App\Http\Requests\Intern;

use App\Enums\FinalReportProductType;
use App\Enums\UserRole;
use App\Rules\FinalProductFile;
use App\Rules\HttpLink;
use App\Services\FinalReportProductService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates placement deliverables for intern creation and editing, using FinalProductFile, HttpLink
 * and FinalReportProductPolicy.
 */
class SaveFinalReportProductsRequest extends FormRequest
{
    /**
     * Authorize edits through FinalReportProductPolicy update; require the intern role when creating.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->route('product')
            ? ($this->user()?->can('update', $this->route('product')) ?? false)
            : $this->user()?->role === UserRole::INTERN;
    }

    /**
     * Use a bounded list on creation and flat attributes on update. Require URL only for link products and
     * a file only for file products, with an existing file-type product allowed to omit replacement.
     * Enforce the configured size limit and probe file format through FinalProductFile.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $prefix = $product ? '' : 'products.*.';
        $canKeepFile = $product?->type === FinalReportProductType::FILE;
        $fileMax = config('final_reports.max_file_mb', 20) * 1024;

        $rules = [
            $prefix.'title' => ['required', 'string', 'max:255'],
            $prefix.'description' => ['nullable', 'string', 'max:5000'],
            $prefix.'type' => ['required', Rule::enum(FinalReportProductType::class)],
            $prefix.'url' => ['bail', 'nullable', 'required_if:'.$prefix.'type,link', 'prohibited_unless:'.$prefix.'type,link', 'string', 'max:2048', new HttpLink],
            $prefix.'file' => [
                'bail', 'nullable', ...($canKeepFile ? [] : ['required_if:'.$prefix.'type,file']),
                'prohibited_unless:'.$prefix.'type,file', 'file', 'max:'.$fileMax, new FinalProductFile,
            ],
        ];

        return $product ? $rules : [
            'products' => ['required', 'array', 'list', 'min:1', 'max:'.FinalReportProductService::LIMIT],
            'products.*' => ['required', 'array:title,description,type,url,file'],
            ...$rules,
        ];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'products.max' => 'Maksimal 20 produk per penempatan.',
            'products.*.file.required_if' => 'Pilih berkas untuk produk ini.',
            'file.required_if' => 'Pilih berkas untuk produk ini.',
            'products.*.url.required_if' => 'Isi tautan untuk produk ini.',
            'url.required_if' => 'Isi tautan untuk produk ini.',
            'products.*.file.prohibited_unless' => 'Berkas hanya dapat diisi untuk jenis Berkas.',
            'file.prohibited_unless' => 'Berkas hanya dapat diisi untuk jenis Berkas.',
            'products.*.url.prohibited_unless' => 'URL hanya dapat diisi untuk jenis Tautan.',
            'url.prohibited_unless' => 'URL hanya dapat diisi untuk jenis Tautan.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $labels = ['title' => 'judul', 'description' => 'deskripsi', 'type' => 'jenis produk', 'url' => 'tautan', 'file' => 'berkas produk'];

        foreach ($labels as $field => $label) {
            $labels['products.*.'.$field] = $label;
        }

        return $labels + ['products' => 'hasil produk'];
    }
}
