<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\CompletesLinkedinUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class PersonalInfoRequest extends FormRequest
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
        $userId = $this->input('user_id');
        return [
            'name'     => 'nullable|string|max:255',
            'phone' => [
                'required',
                'regex:/^9665\d{8}$/'
            ],
            'email'         => [
                'required',
                'email',
                $userId ? "unique:users,email,{$userId}" : 'unique:users,email'
            ],
            'linkedin_url'      => 'required|url|max:255',
            'image' => 'nullable|image|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'linkedin_url.url' => 'Please enter a valid LinkedIn profile URL.',
            'linkedin_url.max' => 'LinkedIn profile URL cannot exceed 255 characters.',
        ];
    }
}
