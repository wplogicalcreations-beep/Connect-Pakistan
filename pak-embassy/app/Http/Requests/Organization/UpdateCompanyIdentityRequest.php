<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

/** Optional identity details a signed-in company can change itself. Name, type, email and SECP stay with the Embassy. */
class UpdateCompanyIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'pseb_registration_number' => ['nullable', 'string', 'max:255'],
            'pasha_registration_number' => ['nullable', 'string', 'max:255'],
            'ceo_name' => ['nullable', 'string', 'max:255'],
            'ceo_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'has_ksa_registered_company' => ['nullable', 'boolean'],
            'saudi_entity_name' => ['nullable', 'string', 'max:255'],
            'representative_name' => ['nullable', 'string', 'max:255'],
            'representative_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'representative_email' => ['nullable', 'email', 'max:255'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'website_url.url' => 'Please enter a valid website URL, for example https://example.com.',
            '*.regex' => 'Contact numbers must start with 9665 and be 12 digits (9665XXXXXXXX).',
        ];
    }
}
