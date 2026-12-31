<?php

namespace App\Http\Requests\Individual;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteIndividualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Please enter the email.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered or invited.',
        ];
    }
}
