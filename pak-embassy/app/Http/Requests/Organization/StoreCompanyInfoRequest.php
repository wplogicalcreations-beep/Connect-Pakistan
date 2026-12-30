<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyInfoRequest extends FormRequest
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
        return [
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            // All optional (CR-012)
            'company_type' => ['nullable', 'in:product,services,both'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'no_of_staff' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'has_company_certificate' => ['nullable', 'boolean'],
            'industry_area' => ['nullable', 'integer', 'exists:lovs,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'no_of_projects' => ['nullable', 'integer', 'min:0', 'max:1000000'], // optional (CR-014)
            'reference_project' => ['nullable', 'string', 'max:255'],
        ];
    }
}
