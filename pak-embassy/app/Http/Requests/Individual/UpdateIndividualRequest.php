<?php

namespace App\Http\Requests\Individual;

use App\Http\Requests\Concerns\CompletesLinkedinUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateIndividualRequest extends FormRequest
{
    use CompletesLinkedinUrl;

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
        $userId = $this->route('id');
        
        return [
            // Personal Information
            'name' => 'nullable|string|max:255',
            'phone' => [
                'required',
                'regex:/^9665\d{8}$/'
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'linkedin_url' => 'required|url|max:255',
            'image' => 'nullable|image|max:2048',
            
            // Employment Information
            'current_employer' => 'required|string|max:255', // shown as Company Name (CR-005)
            'level_id' => 'nullable|exists:lovs,id',
            'influence_ability_id' => 'nullable|exists:lovs,id',
            
            // Employment Area
            'industry_area_id' => 'nullable|exists:lovs,id',
            'work_domain_id' => 'nullable|exists:lovs,id',
            'skills' => 'nullable|array',
            'skills.*' => 'exists:skills,id',
            // 'additional_skills' => 'nullable|array',
            // 'additional_skills.*' => 'string|max:255',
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
            // Personal Information
            'name.string' => 'Full name must be a valid string.',
            'name.max' => 'Full name cannot exceed 255 characters.',
            
            'phone.required' => 'Mobile number is required.',
            'phone.regex' => 'Mobile number must start with 9665 and be 12 digits total (9665XXXXXXXX).',
            
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            
            'linkedin_url.required' => 'LinkedIn profile is required.',
            'linkedin_url.max' => 'LinkedIn profile URL cannot exceed 255 characters.',
            'linkedin_url.url' => 'Please enter a valid LinkedIn profile URL.',
            
            'image.image' => 'Profile photo must be an image file.',
            'image.max' => 'Profile photo cannot exceed 2MB.',
            
            // Employment Information
            'current_employer.required' => 'Company name is required. Type None if the person does not work for a company.',
            'current_employer.max' => 'Company name cannot exceed 255 characters.',

            'level_id.exists' => 'Selected level does not exist.',
            
            'influence_ability_id.exists' => 'Selected influence ability does not exist.',
            
            // Employment Area
            'industry_area_id.exists' => 'Selected employer industry does not exist.',
            
            'work_domain_id.exists' => 'Selected work domain does not exist.',
            
            'skills.array' => 'Skills must be provided as an array.',
            'skills.*.exists' => 'One or more selected skills do not exist.',
            
            // 'additional_skills.array' => 'Additional skills must be provided as an array.',
            // 'additional_skills.*.string' => 'Each additional skill must be a valid string.',
            // 'additional_skills.*.max' => 'Additional skill cannot exceed 255 characters.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422));
    }
}

