<?php

namespace App\Http\Requests\Organization;

use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyIdentityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** An invited company completes the record the Embassy created, so what the Embassy entered stays (CR-003). */
    protected function prepareForValidation(): void
    {
        $company = Organization::pendingInvitation()->find($this->input('organization_id'));
        if ($company) {
            $this->merge($company->only(['organization_type', 'name', 'ceo_email']));
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $orgType = $this->input('organization_type', 'PAK');
        $isKsa = $orgType === 'KSA';

        return [
            'organization_type' => ['required', Rule::in(['PAK', 'KSA'])],

            'name' => ['required', 'string', 'max:255'],

            // CR-012: only SECP is mandatory, and only for Pakistani companies.
            // Name and email are what the Embassy registers the company with.
            'secp_registration_number' => [$isKsa ? 'nullable' : 'required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'ceo_name' => ['nullable', 'string', 'max:255'],
            'ceo_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('organizations', 'ceo_email')
                    ->ignore($this->input('organization_id') ?? null)
                    ->whereNull('deleted_at'),
            ],

            'pseb_registration_number' => ['nullable', 'string', 'max:255'],
            'pasha_registration_number' => ['nullable', 'string', 'max:255'],
            'ceo_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'has_ksa_registered_company' => ['nullable', 'boolean'],
            'saudi_entity_name' => ['nullable', 'string', 'max:255'],
            'representative_name' => ['nullable', 'string', 'max:255'],
            'representative_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'representative_email' => ['nullable', 'email', 'max:255'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,svg', 'max:2048'],
        ];
    }
}
