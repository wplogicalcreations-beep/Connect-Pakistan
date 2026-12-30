<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

/** Project details a signed-in company can fill in or change after sign-up (CR-014). */
class UpdateCompanyProjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_of_projects' => ['present', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'reference_project' => ['present', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_of_projects.integer' => 'Number of projects must be a whole number.',
            'no_of_projects.min' => 'Number of projects cannot be negative.',
            'no_of_projects.max' => 'Number of projects is too large.',
            'reference_project.max' => 'Reference projects cannot exceed 255 characters.',
        ];
    }
}
