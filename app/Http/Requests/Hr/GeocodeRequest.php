<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class GeocodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:3', 'max:200']];
    }

    public function messages(): array
    {
        return ['q.required' => 'Masukkan alamat yang ingin dicari.', 'q.min' => 'Alamat pencarian minimal 3 karakter.', 'q.max' => 'Alamat pencarian terlalu panjang.'];
    }
}
