<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Authorizes profile actions against the authenticated account and defaults to an empty whitelist. */
abstract class ProfileRequest extends FormRequest
{
    /**
     * Require an active owner for the self-only route.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user() !== null
            && Gate::allows('access-profile', $this->user());
    }

    /**
     * Accept no fields for actions without a request body.
     *
     * @return array
     */
    public function rules(): array
    {
        return [];
    }
}
