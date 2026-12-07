<?php

namespace App\Http\Requests\Profile;

/** Restricts profile photos before the service decodes their actual image content. */
class UploadProfilePhotoRequest extends ProfileRequest
{
    /**
     * Accept JPEG, PNG and WebP up to 2 MiB and 2048 pixels per side.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'photo' => ['bail', 'required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=2048,max_height=2048'],
        ];
    }
}
