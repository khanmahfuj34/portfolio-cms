<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasNavItemValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePortfolioNavItemRequest extends FormRequest
{
    use HasNavItemValidation;

    public function authorize(): bool
    {
        $portfolio = $this->route('portfolio');

        return $portfolio !== null && $this->user()?->can('update', $portfolio) === true;
    }

    public function rules(): array
    {
        return $this->navItemFieldRules(isUpdate: false);
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateNavDestinationExclusivity($validator, skipWhenOmitted: false);
    }
}
