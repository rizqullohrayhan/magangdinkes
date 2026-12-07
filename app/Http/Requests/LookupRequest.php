<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validate options search arguments before accessing a lookup source. */
class LookupRequest extends FormRequest
{
    /** @return array<string, list<string>> Rules shared by Select2 lookup endpoints. */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'subdivision_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
