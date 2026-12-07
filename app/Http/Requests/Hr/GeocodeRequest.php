<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/** Validates address search for SDMK attendance location setup. */
class GeocodeRequest extends FormRequest
{
    /**
     * Require hr_admin.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    /**
     * Require a search string of 3 to 200 characters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:3', 'max:200']];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['q.required' => 'Masukkan alamat yang ingin dicari.', 'q.min' => 'Alamat pencarian minimal 3 karakter.', 'q.max' => 'Alamat pencarian terlalu panjang.'];
    }
}
