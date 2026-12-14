<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests;

use App\Http\FormRequest;

class UpdateProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->user()) ?? false;
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'bail', 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:2048', 'dimensions:max_width=4096,max_height=4096',
            ],
            'user_id' => ['prohibited'],
            'profile_photo_path' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.image' => 'Choose a valid JPEG, PNG, or WebP image.',
            'photo.mimes' => 'Choose a JPEG, PNG, or WebP image.',
            'photo.max' => 'Your photo must be 2 MB or smaller.',
            'photo.dimensions' => 'Your photo must be no larger than 4096 by 4096 pixels.',
        ];
    }
}
