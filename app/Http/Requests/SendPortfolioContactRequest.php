<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendPortfolioContactRequest extends FormRequest
{
    /**
     * Determine if the visitor is authorized to submit a contact message.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize visitor inputs before validation without mutating newline header-injection markers
     * so malicious header payloads are explicitly rejected by validation rules.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('email'))) {
            $merge['email'] = strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('subject'))) {
            $merge['subject'] = trim($this->input('subject'));
        }

        if (is_string($this->input('message'))) {
            $merge['message'] = trim($this->input('message'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n\x00]/'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n\x00]/'],
            'message' => ['required', 'string', 'max:5000', 'not_regex:/\x00/'],
            // Honeypot trap field: legitimate human visitors leave this empty.
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * Custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.max' => 'Name must not exceed 100 characters.',
            'name.not_regex' => 'Name contains invalid characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.not_regex' => 'Email contains invalid characters.',
            'subject.required' => 'Please enter a subject.',
            'subject.max' => 'Subject must not exceed 200 characters.',
            'subject.not_regex' => 'Subject contains invalid characters.',
            'message.required' => 'Please enter a message.',
            'message.max' => 'Message must not exceed 5000 characters.',
            'website.max' => 'Unable to process this submission.',
        ];
    }
}
