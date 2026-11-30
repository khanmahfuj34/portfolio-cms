<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

trait HasNavItemValidation
{
    /**
     * Shared validation rules for standalone navigation item create/update requests.
     *
     * @return array<string, array<int, string>>
     */
    protected function navItemFieldRules(bool $isUpdate = false): array
    {
        $presence = $isUpdate ? 'sometimes' : 'required';

        return [
            'label' => [
                $presence,
                ...($isUpdate ? ['required'] : []),
                'string',
                'max:80',
            ],
            'section_key' => [
                ...($isUpdate ? ['sometimes'] : []),
                'nullable',
                'string',
                'max:80',
                'regex:/^[a-z][a-z0-9_-]*$/',
            ],
            'url' => [
                ...($isUpdate ? ['sometimes'] : []),
                'nullable',
                'string',
                'url:http,https',
                'max:255',
            ],
            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
            'is_visible' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Enforce mutual exclusivity between section_key and url.
     */
    protected function validateNavDestinationExclusivity(Validator $validator, bool $skipWhenOmitted = false): void
    {
        $validator->after(function (Validator $validator) use ($skipWhenOmitted): void {
            if ($skipWhenOmitted && ! $this->exists('section_key') && ! $this->exists('url')) {
                return;
            }

            $hasSection = filled($this->input('section_key'));
            $hasUrl = filled($this->input('url'));

            if ($hasSection === $hasUrl) {
                $validator->errors()->add(
                    'section_key',
                    'Provide exactly one destination: section_key or url.'
                );
            }
        });
    }
}
