<?php

namespace App\Http\Requests\Concerns;

use App\Services\CloudinaryProfilePhotoService;

trait HasProfilePhotoValidation
{
    /**
     * Shared validation rules for portfolio-specific profile photo uploads.
     *
     * Dimensions are intentionally not restricted on upload; Cloudinary handles
     * safe server-side scaling and optimization.
     *
     * @return array<string, array<int, string>>
     */
    protected function profilePhotoRules(bool $allowRemoval = false): array
    {
        $rules = [
            'profile_photo' => [
                'nullable',
                'file',
                'image',
                'mimes:' . implode(',', CloudinaryProfilePhotoService::ALLOWED_FORMATS),
                'mimetypes:' . implode(',', CloudinaryProfilePhotoService::ALLOWED_MIME_TYPES),
                'max:' . CloudinaryProfilePhotoService::MAX_FILE_SIZE_KB,
            ],
        ];

        if ($allowRemoval) {
            $rules['remove_profile_photo'] = [
                'nullable',
                'boolean',
            ];
        }

        return $rules;
    }

    /**
     * Custom user-friendly validation messages for profile photo uploads.
     *
     * @return array<string, string>
     */
    protected function profilePhotoMessages(): array
    {
        return [
            'profile_photo.file' => 'Please upload a valid profile photo file.',
            'profile_photo.image' => 'The profile photo must be a valid image (JPG, JPEG, PNG, or WebP).',
            'profile_photo.mimes' => 'Allowed profile photo formats are JPG, JPEG, PNG, and WebP.',
            'profile_photo.mimetypes' => 'Allowed profile photo formats are JPG, JPEG, PNG, and WebP.',
            'profile_photo.max' => 'The profile photo may not be larger than 5 MB.',
        ];
    }
}
