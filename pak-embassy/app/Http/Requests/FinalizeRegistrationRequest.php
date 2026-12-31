<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class FinalizeRegistrationRequest extends FormRequest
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
            'current_employer'      => 'required|string|max:255', // shown as Company Name (CR-005)
            'passcode'              => 'required|string|size:6|confirmed',
            'passcode_confirmation' => 'required|string|size:6',
            'termsCheck'            => 'accepted', // ✅ checkbox must be checked
            'disclaimer'            => 'accepted',
        ];
    }

    public function messages(): array
    {
        return [
            'current_employer.required' => 'Company name is required. If you do not work for a company, type None.',
            'current_employer.max' => 'Company name cannot exceed 255 characters.',
            'disclaimer.accepted' => 'Please accept the disclaimer to complete your registration.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'errors' => $validator->errors()
        ], 422));
    }
}
