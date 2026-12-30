<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** CR-003: name and email are all the Embassy provides to onboard a company. */
class InviteOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Decides whether SECP is mandatory later on; Pakistani unless chosen otherwise
        $this->merge(['organization_type' => $this->input('organization_type') ?? 'PAK']);
    }

    public function rules(): array
    {
        return [
            'organization_type' => ['required', Rule::in(['PAK', 'KSA'])],
            'name' => ['required', 'string', 'max:255'],
            'ceo_email' => [
                'required', 'email', 'max:255',
                Rule::unique('organizations', 'ceo_email')->withoutTrashed(),
                Rule::unique('users', 'email')->withoutTrashed(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the company name.',
            'ceo_email.required' => 'Please enter the company email.',
            'ceo_email.email' => 'Please enter a valid email address.',
            'ceo_email.unique' => 'This email is already registered or invited.',
        ];
    }
}
