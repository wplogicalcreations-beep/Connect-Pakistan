<?php

namespace App\Http\Requests;

use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequestForm extends FormRequest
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
        $time = ['required', 'regex:/^([01]\d|2[0-3]):(00|30)$/'];

        return [
            'coworking_space_id' => ['bail', 'required', 'integer', Rule::exists('coworking_spaces', 'id')->where('is_available', true)->where('is_active', true)->withoutTrashed()],
            'people_count'       => 'required|in:1,2,3-4,5-9,10-19,20-49,50-99,100+',
            'space_type'         => 'required|string|max:255',
            'duration_type'      => ['required', Rule::in(array_keys(BookingRequest::DURATION_TYPES))],
            'start_date'         => 'required|date_format:Y-m-d',
            'end_date'           => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'start_time'         => $time,
            'end_time'           => $time,
            'first_name'         => 'required|string|max:255',
            'last_name'          => 'required|string|max:255',
            'phone_number'       => ['required', 'regex:/^9665\d{8}$/'],
            'email'              => 'required|email|max:255',
            'company_name'       => 'nullable|string|max:255',
            'terms'              => 'accepted',
        ];
    }

    /** Checks of the whole period, once each field is right by itself. */
    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->hasAny(['coworking_space_id', 'duration_type', 'start_date', 'end_date', 'start_time', 'end_time'])) {
                return;
            }

            $space = CoworkingSpace::find($this->coworking_space_id);
            if (!$space->isOpen()) {
                $validator->errors()->add('coworking_space_id', $this->messages()['coworking_space_id.exists']);
                return;
            }

            $type = $this->duration_type;
            [$start, $end] = [$this->startsAt(), $this->endsAt()];

            if (!array_key_exists($type, $space->bookingPrices())) {
                $validator->errors()->add('duration_type', "This space cannot be booked by {$type}.");
            } elseif ($start <= BookingRequest::localNow()) {
                $validator->errors()->add($start->isSameDay(BookingRequest::localNow()) ? 'start_time' : 'start_date', 'The booking must start in the future.');
            } elseif ($end <= $start) {
                $validator->errors()->add('end_time', 'The end time must be after the start time.');
            } elseif ($type === 'hours' && $start->diffInMinutes($end) < 60) {
                $validator->errors()->add('end_time', 'The shortest booking is 1 hour.');
            } elseif ($space->available_until && $end->copy()->startOfDay() > $space->available_until) {
                $validator->errors()->add('end_date', 'This space can be booked until ' . $space->available_until->format('j M Y') . '.');
            } elseif ($end > $start->copy()->addYear()) {
                $validator->errors()->add('end_date', 'A booking can be at most one year long.');
            } elseif (BookingRequest::overlapping($space->id, $type, $start, $end)->contains(fn ($booking) => $booking->user_id === $this->user()->id && !$booking->isRejected())) {
                $validator->errors()->add('start_date', 'You have already requested this space for this time.');
            } elseif ($space->isExclusive() && BookingRequest::overlapping($space->id, $type, $start, $end)->contains->isApproved()) {
                $validator->errors()->add('start_date', 'This space is already booked for this time. Please choose another time.');
            }
        }];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse("{$this->start_date} {$this->start_time}");
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse("{$this->end_date} {$this->end_time}");
    }

    public function messages(): array
    {
        return [
            'coworking_space_id.required' => 'Please select a coworking space.',
            'coworking_space_id.exists' => 'This space is not available for booking at the moment.',
            'people_count.required' => 'Please select the number of people.',
            'space_type.required' => 'Please select a space type.',
            'duration_type.*' => 'Please select hours or days.',
            'start_date.*' => 'Please select a valid start date.',
            'end_date.after_or_equal' => 'The end date cannot be before the start date.',
            'end_date.*' => 'Please select a valid end date.',
            'start_time.*' => 'Please select a start time.',
            'end_time.*' => 'Please select an end time.',
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone_number.required' => 'Phone number is required.',
            'phone_number.regex' => 'Phone number must start with 9665 and be 12 digits total (9665XXXXXXXX).',
            'email.required' => 'Email is required.',
            'email.email' => 'The email must be a valid email address.',
            'terms.accepted' => 'You must accept the terms and conditions.',
        ];
    }
}
