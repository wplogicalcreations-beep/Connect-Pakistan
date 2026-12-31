<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organizationId = $this->route('id');
        $orgType = $this->input('organization_type', 'PAK');
        $isKsa = $orgType === 'KSA';
        return [
            // Company Identity (CR-012: besides name and email, only SECP is mandatory, for Pakistani companies)
            'organization_type' => ['required', Rule::in(['PAK', 'KSA'])],
            'name' => ['required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'secp_registration_number' => [$isKsa ? 'nullable' : 'required', 'string', 'max:255'],
            'pseb_registration_number' => ['nullable', 'string', 'max:255'],
            'pasha_registration_number' => ['nullable', 'string', 'max:255'],
            'ceo_name' => ['nullable', 'string', 'max:255'],
            'ceo_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'ceo_email' => ['required', 'email', 'max:255', Rule::unique('organizations', 'ceo_email')->ignore($organizationId)->whereNull('deleted_at')],
            'has_ksa_registered_company' => ['nullable', 'boolean'],
            'saudi_entity_name' => ['nullable', 'string', 'max:255'],
            'representative_name' => ['nullable', 'string', 'max:255'],
            'representative_contact' => ['nullable', 'regex:/^9665\d{8}$/'],
            'representative_email' => ['nullable', 'email', 'max:255'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            
            // Company Info
            'company_type' => ['nullable', 'in:product,services,both'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'no_of_staff' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'has_company_certificate' => ['nullable', 'boolean'],
            'industry_area' => ['nullable', 'integer', 'exists:lovs,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'no_of_projects' => ['nullable', 'integer', 'min:0', 'max:1000000'], // optional (CR-014)
            'reference_project' => ['nullable', 'string', 'max:255'],
            
            // Products (optional, CR-013); a name is only needed when capabilities are given
            'product_name' => ['nullable', 'array'],
            'product_name.*' => ['nullable', 'required_with:product_capabilities.*', 'string', 'max:255'],
            'product_capabilities' => ['nullable', 'array'],
            'product_capabilities.*' => ['nullable', 'string'],

            // Service Info (optional, CR-013)
            'service_domains' => ['nullable', 'array'],
            'service_domains.*' => ['exists:lovs,id'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
            'ip' => ['nullable', 'string', 'max:255'],
            'staff_certification' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Company Identity
            'organization_type.required' => 'Organization type is required.',
            'organization_type.in' => 'Organization type must be either PAK or KSA.',

            'name.required' => 'Company name is required.',
            'name.string' => 'Company name must be a valid string.',
            'name.max' => 'Company name cannot exceed 255 characters.',
            
            'website_url.url' => 'Please enter a valid website URL.',
            'website_url.max' => 'Website URL cannot exceed 255 characters.',
            
            'secp_registration_number.required' => 'SECP registration number is required.',
            
            'ceo_name.string' => 'CEO name must be a valid string.',
            'ceo_name.max' => 'CEO name cannot exceed 255 characters.',
            
            'ceo_contact.regex' => 'CEO contact must start with 9665 and be 12 digits total (9665XXXXXXXX).',
            
            'ceo_email.required' => 'CEO email is required.',
            'ceo_email.email' => 'Please enter a valid CEO email address.',
            'ceo_email.unique' => 'This CEO email is already registered.',
            'ceo_email.max' => 'CEO email cannot exceed 255 characters.',
            
            'has_ksa_registered_company.boolean' => 'Invalid value for KSA registration status.',
            
            'saudi_entity_name.string' => 'Saudi entity name must be a valid string.',
            'saudi_entity_name.max' => 'Saudi entity name cannot exceed 255 characters.',
            
            'representative_name.string' => 'Representative name must be a valid string.',
            'representative_name.max' => 'Representative name cannot exceed 255 characters.',
            
            'representative_contact.regex' => 'Representative contact must start with 9665 and be 12 digits total (9665XXXXXXXX).',
            
            'representative_email.email' => 'Please enter a valid representative email address.',
            'representative_email.max' => 'Representative email cannot exceed 255 characters.',
            
            'company_logo.image' => 'Company logo must be an image file.',
            'company_logo.mimes' => 'Company logo must be a jpg, jpeg, png, or webp file.',
            'company_logo.max' => 'Company logo cannot exceed 2MB.',
            
            // Company Info
            'company_type.in' => 'Company type must be product, services or both.',
            
            'years_of_experience.integer' => 'Years of experience must be a number.',
            'years_of_experience.max' => 'Years of experience is too large.',
            'years_of_experience.min' => 'Years of experience cannot be negative.',
            
            'no_of_staff.integer' => 'Number of staff must be a number.',
            'no_of_staff.max' => 'Number of staff is too large.',
            'no_of_staff.min' => 'Number of staff must be at least 1.',
            
            'has_company_certificate.boolean' => 'Invalid value for company certificate status.',
            
            'industry_area.integer' => 'Industry area must be a valid selection.',
            'industry_area.exists' => 'Selected industry area does not exist.',
            
            'no_of_projects.integer' => 'Number of projects must be a number.',
            'no_of_projects.min' => 'Number of projects cannot be negative.',
            'no_of_projects.max' => 'Number of projects is too large.',
            
            // Products
            'product_name.array' => 'Product names must be provided as an array.',
            'product_name.*.required_with' => 'Please enter the product name.',
            'product_name.*.string' => 'Each product name must be a valid string.',
            'product_name.*.max' => 'Product name cannot exceed 255 characters.',
            
            'product_capabilities.array' => 'Product capabilities must be provided as an array.',
            'product_capabilities.*.string' => 'Each product capability must be a valid string.',
            
            // Service Info
            'service_domains.array' => 'Service domains must be provided as an array.',
            'service_domains.*.exists' => 'One or more selected service domains do not exist.',
            
            'skills.array' => 'Skills must be provided as an array.',
            'skills.*.exists' => 'One or more selected skills do not exist.',
            
            'ip.string' => 'IP on Implement Methodologies must be a valid string.',
            'ip.max' => 'IP on Implement Methodologies cannot exceed 255 characters.',
            
            'staff_certification.string' => 'Staff certification must be a valid string.',
            'staff_certification.max' => 'Staff certification cannot exceed 255 characters.',
        ];
    }

}

