<?php

namespace App\Http\Requests;

use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Verify the operator before creating an ownership challenge. */
class ChangeEmailRequest extends FormRequest
{
    /**
     * Require privileged assistance for every explicitly targeted account.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return ! $this->route('account') || $this->user()->can('assistEmail', $this->route('account'));
    }

    /**
     * Normalize addresses before format checks and reservation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->new_email)) {
            $this->merge(['new_email' => mb_strtolower(trim($this->new_email))]);
        }
    }

    /**
     * Proof of current access. Add the second-factor rule here when enrolled.
     *
     * @return array
     */
    public function rules(): array
    {
        return ['new_email' => ['required', 'string', 'email', 'max:255'], 'current_password' => ['required', 'string', 'current_password']]
            + ($this->route('account') ? ['reason' => ['required', 'string', 'min:10', 'max:1000'], 'verified' => ['accepted']] : []);
    }

    /**
     * Reject active and archived owners without disclosing their status.
     *
     * @return array
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $target = $this->route('account') ?? $this->user();
            if (User::withTrashed()->whereRaw('lower(email) = ?', [$this->new_email])->exists()
                || EmailChangeRequest::pending()->where('reserved_email', $this->new_email)->where('user_id', '!=', $target->id)->exists()) {
                $validator->errors()->add('new_email', __('email_changes.unavailable'));
            }
        }];
    }

    /**
     * Localized labels for validation feedback.
     *
     * @return array
     */
    public function attributes(): array
    {
        return ['new_email' => 'email baru', 'current_password' => 'kata sandi saat ini', 'reason' => 'alasan', 'verified' => 'verifikasi identitas'];
    }
}
