@extends('dashboard-layouts.user-layout.master')

@section('content')
<div class="event-top mt-4 mb-3">
    <a href="{{ route('co-work-space.list') }}"><img src="{{ asset('user-dash-img/ph_arrow-left-bold.svg')}}" alt="ph_arrow-left-bold image">Go
        Back</a>
</div>
<div class="container my-5 text-style">
    <div class="row">
        <div class="col-md-6">
                        <!-- Title -->
            <h4 class="fw-bold">{{$space->name}}</h4>
            <p class="text-muted">{{ collect([$space->facility_name, $space->location])->filter()->join(' - ') }}</p>
            <p>
                {{ $space->space_type }}{{ $space->people ? " for {$space->people} people" : '' }}<br>
                <strong>{{ $space->price_label }}</strong>
            </p>
    <p><x-availability-badge :space="$space"/></p>

            <!-- Image -->
            

            <!-- Overview -->
            <h6 class="fw-bold mb-2">Co-WorkSpace Overview</h6>
            <div>{!! clean_html($space->space_overview) !!}</div>

            <!-- Options -->
            <h6 class="fw-bold mt-4 mb-2">Co-WorkSpace Options</h6>
            <p>{!!clean_html($space->space_description)!!}</p>
            <!-- Amenities -->
            <h6 class="fw-bold mt-4 mb-2">Amenities</h6>
            {!!clean_html($space->space_amenities)!!}
        </div>
        <div class="col-md-6">
            <x-space-pictures :space="$space"/>
        </div>
    </div>

    
    <!-- Location -->
    <h6 class="fw-bold mt-4 mb-2">Location</h6>
    <p><i class="bi bi-geo-alt-fill text-success me-2"></i>{{$space->location}}</p>
    <div class="ratio ratio-16x9 mb-4">
        <iframe src="https://www.google.com/maps?q=24.7136,46.6753&z=15&output=embed" allowfullscreen
            loading="lazy">
        </iframe>
    </div>

    <!-- Contact -->
    <h6 class="fw-bold mt-4 mb-2">Contact</h6>
    <p>Get in touch with us to learn more or schedule a tour:</p>
    <p><strong>Phone:</strong> <a href="tel:{{$space->phone}}" class="text-decoration-none">{{$space->phone}}</a>
    </p>
    <p><strong>Email:</strong> <a href="mailto:{{$space->email}}"
            class="text-decoration-none">{{$space->email}}</a></p>

    <!-- Book Button -->
    @if(hasRequestedBooking(auth()->user(), $space))
    <button class="btn btn-secondary mt-3" disabled>Already Requested</button>
    @elseif(!$space->is_available)
    <button class="btn btn-secondary mt-3" disabled>Not Available</button>
    @else
    <button class="btn btn-success mt-3" data-bs-toggle="modal" data-bs-target="#stepModal">
        Book Now →
    </button>
    @endif
</div>
<div class="container">
    <div class="row mt-5">
    <div class="event-top mb-3">
        <div>
            <h5>Other Coworking Spaces</h5>
        </div>

    </div>
    <div class="row g-3">
        @include('user-dashboard.work-space.partials.single-coworking-space', ['coworkingSpaces' => $coworkingSpaces])
    </div>
</div>
</div>

<!-- Modal -->
@include('modals.booking-space-form')

@endsection
@section('js-file')
<script src="{{ asset('js/validations/booking-form-validation.js') }}"></script>
<script src="{{ asset('js/space-booking.js') }}?v=2"></script>
@endsection