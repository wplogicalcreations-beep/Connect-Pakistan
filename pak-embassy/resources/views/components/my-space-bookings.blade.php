@props(['space'])
@php($bookings = $space->currentBookingsOf(auth()->user()))
@if($bookings->isNotEmpty())
<div class="mt-4" id="myBookings">
    <h6 class="fw-bold mb-2">Your Booking Requests for This Space</h6>
    @foreach($bookings as $booking)
    <p class="mb-2">
        <span class="badge {{ $booking->status_badge }} me-2">{{ $booking->status_label }}</span>
        {{ $booking->start_label }}{{ $booking->ends_at ? " to {$booking->end_label}" : '' }} ({{ $booking->duration_label }})
    </p>
    @endforeach
</div>
@endif
