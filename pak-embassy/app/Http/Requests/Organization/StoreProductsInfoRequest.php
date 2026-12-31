<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductsInfoRequest extends FormRequest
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
            // Products are optional (CR-013); a name is only needed when capabilities are given
            'name' => ['nullable', 'array'],
            'name.*' => ['nullable', 'required_with:capabilities.*', 'string', 'max:255'],
            'capabilities' => ['nullable', 'array'],
            'capabilities.*' => ['nullable', 'string'],
            'product_id' => ['sometimes', 'array'],
            'product_id.*' => ['nullable', 'integer', 'exists:products,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.*.required_with' => 'Please enter the product name.',
            'name.*.max' => 'Product name cannot exceed 255 characters.',
        ];
    }
}
