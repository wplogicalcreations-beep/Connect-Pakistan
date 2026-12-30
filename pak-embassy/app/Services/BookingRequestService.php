<?php

namespace App\Services;

use App\Http\Requests\BookingRequestForm;
use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use App\Models\Status;

class BookingRequestService
{
    public function createRequest(BookingRequestForm $request)
    {
        $type = $request->duration_type;
        $count = BookingRequest::countDuration($type, $request->startsAt(), $request->endsAt());
        $price = CoworkingSpace::find($request->coworking_space_id)->bookingPrices()[$type];

        return BookingRequest::create([
            'user_id' => auth()->id(),
            'coworking_space_id' => $request->coworking_space_id,
            'status_id' => Status::getStatusIdBySlug('pending'), // Until staff approve or reject it
            'people_count' => $request->people_count,
            'space_type' => $request->space_type,
            'starts_at' => $request->startsAt(),
            'ends_at' => $request->endsAt(),
            'duration_type' => $type,
            'duration_count' => $count,
            'total_price' => $price === null ? null : round($price * $count, 2),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone_number' => $request->phone_number,
            'email' => $request->email,
            'company_name' => $request->company_name,
            'estimated_start_date' => $request->start_date,
        ]);
    }
}
