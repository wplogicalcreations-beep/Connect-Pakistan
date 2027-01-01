<?php

namespace App\Http\Requests;

use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for adding a space and, when the route has one, for editing it. */
class StoreCoworkingSpaceRequest extends FormRequest
{
    private const MAX_PICTURES = 10;

    public function authorize(): bool
    {
        return true; // The routes check the permissions
    }

    public function rules(): array
    {
        $space = $this->route('space');

        return [
            'facility_name'   => 'required|string|max:255',
            'name'            => ['required', 'string', 'max:255', Rule::unique('coworking_spaces', 'name')
                ->where('facility_name', $this->input('facility_name'))->withoutTrashed()->ignore($space)],
            'phone'           => ['required', 'regex:/^(05\d{8}|9665\d{8}|\+9665\d{8})$/'],
            'email'           => 'required|email|max:255',
            'hourly_price'    => 'nullable|required_without:daily_price|numeric|min:0.01|max:9999999',
            'daily_price'     => 'nullable|required_without:hourly_price|numeric|min:0.01|max:9999999',
            'people'          => 'required|integer|min:1|max:100000',
            'space_type'      => ['required', Rule::in(CoworkingSpace::TYPES)],
            'location'        => 'required|string|max:255',
            'is_active'       => 'required|boolean',
            'is_available'    => 'required|boolean',
            'available_from'  => 'required|date_format:Y-m-d|after:2020-01-01', // Not the year 0027, when only "27" was typed
            // A new space must still have days left; an older one can be edited after its last day
            'available_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:available_from',
                ...($space ? [] : ['after_or_equal:' . BookingRequest::localNow()->toDateString()])],
            'space_overview'  => 'required|string',
            'space_description' => 'required|string',
            'space_amenities' => 'required|string',
            'images'          => [$space ? 'nullable' : 'required', 'array'],
            'images.*'        => 'image|mimes:jpeg,jpg,png,gif|max:2048',
            'remove_images'   => 'nullable|array',
            'remove_images.*' => 'integer',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $kept = $this->route('space')?->images()->whereNotIn('id', (array) $this->input('remove_images', []))->count() ?? 0;
            $total = $kept + count((array) $this->file('images', []));

            if ($total < 1 && !$validator->errors()->has('images')) {
                $validator->errors()->add('images', 'Please keep or add at least one picture.');
            } elseif ($total > self::MAX_PICTURES) {
                $validator->errors()->add('images', 'A space can have at most ' . self::MAX_PICTURES . ' pictures.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'room or space name', 'people' => 'number of seats', 'space_description' => 'description', 'space_amenities' => 'amenities'];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'This facility already has a room or space with this name.',
            'hourly_price.required_without' => 'Please enter an hourly price, a daily price, or both.',
            'daily_price.required_without' => 'Please enter an hourly price, a daily price, or both.',
            'available_from.*' => 'Please select the first day on which the space is available.',
            'available_until.after_or_equal' => 'The last day cannot be in the past or before the first day.',
            'available_until.*' => 'Please select the last day on which the space is available.',
            'images.required' => 'Please add at least one picture.',
            'images.*.image' => 'Pictures must be in JPEG, JPG, PNG or GIF format.',
            'images.*.mimes' => 'Pictures must be in JPEG, JPG, PNG or GIF format.',
            'images.*.max' => 'Each picture can be at most 2,048 KB.',
            'images.*.uploaded' => 'Each picture can be at most 2,048 KB.',
        ];
    }
}
