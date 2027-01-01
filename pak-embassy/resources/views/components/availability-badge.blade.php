@props(['space'])
<span {{ $attributes->class(['badge', $space->isOpen() ? 'bg-success' : 'bg-secondary']) }}>{{ $space->isOpen() ? 'Available' : 'Not Available' }}</span>@if($space->booking_dates) <small class="d-block text-muted">Booking dates: {{ $space->booking_dates }}</small>@endif
