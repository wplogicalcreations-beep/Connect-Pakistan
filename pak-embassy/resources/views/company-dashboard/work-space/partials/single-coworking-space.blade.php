@forelse ($coworkingSpaces as $coworkingSpace)
<div class="col-md-6 col-lg-4 col-sm-12 mb-2">
    <div class="card shadow-sm h-100">
        <img src="{{ uploaded_image_url($coworkingSpace->images->first()?->path, 'user-dash-img/workSpace-two.png') }}"
            class="card-img-top"
            alt="{{ $coworkingSpace->name }}">
        <div class="card-body px-0 mx-3 border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">{{$coworkingSpace->name}}</h6>
            </div>
            <p class="text-muted small mb-2">{{ collect([$coworkingSpace->facility_name, $coworkingSpace->location])->filter()->join(' - ') }}</p>
            <x-availability-badge :space="$coworkingSpace" class="mb-3"/>
            <p class="small mb-2">{{ $coworkingSpace->space_type }}{{ $coworkingSpace->people ? " for {$coworkingSpace->people} people" : '' }}</p>
            <p class="small text-muted">{{ $coworkingSpace->excerpt('space_overview') }}</p>
            @if($coworkingSpace->space_amenities)
            <p class="small text-muted"><strong>Amenities:</strong> {{ $coworkingSpace->excerpt('space_amenities') }}</p>
            @endif
            <div class="d-flex align-items-center justify-content-between mt-2">
                <span class="badge bg-light text-success border-success">{{ $coworkingSpace->price_label }}</span>
            </div>
        </div>
        <div class="card-footer bg-transparent border-0 text-center">
            <button class="btn btn-outline-success btn-sm "> <a href="{{ url('/company/co-work-space-detail/'.$coworkingSpace->id)}}" class="text-decoration-none">Explore Now →</a> </button>
        </div>
    </div>
</div>
@empty
<div class="col-12">
    <div class="single-card text-center p-5 shadow-sm rounded">
        <!-- <img src="{{ asset('images/no-events.png') }}"
                                alt="No Events"
                                class="img-fluid mb-3"
                                style="max-width:150px;"> -->
        <h4 class="mb-2">No Coworking Space Posted</h4>
        <p class="text-muted">Stay tuned! We’ll be posting new Coworking Space soon.</p>
    </div>
</div>
@endforelse