<div class="step-content active">
    <h5 class="fw-bold">Co-WorkSpace Enquiry</h5>
    <div class="finish-tick-mark mx-auto my-3"></div>
    <p>Co-workspace enquiry has been submitted!</p>
    
    <div class="row justify-content-center">
        <div class="col-md-4">
            <!-- current status -->
            <div class="text-center">
                <p>
                    <h4 class="text-uppercase">{{ $enquiry->status_label }}</h4>
                </p>
            </div>

            <div class="bg-light px-3 py-3 text-start rounded">
                <!-- Room or space -->
                <p><strong>{{ $enquiry->coworkingSpace?->full_name }}</strong></p>

                <!-- Requested by -->
                <p>
                    {{ $enquiry->first_name }} {{ $enquiry->last_name }}{{ $enquiry->company_name ? " ({$enquiry->company_name})" : '' }}<br>
                    {{ $enquiry->phone_number }}<br>{{ $enquiry->email }}
                </p>

                <!-- Date -->
                <p>
                    <img class="pe-1" src="{{ asset('user-dash-img/uil_calender.svg') }}" alt="Calendar"> 
                    <span>{{ $enquiry->start_label }}{{ $enquiry->ends_at ? " to {$enquiry->end_label}" : '' }}</span>
                </p>

                <!-- Space Type -->
                <p>
                    <img class="pe-1" src="{{ asset('user-dash-img/step-icon.svg') }}" alt="Space Type"> 
                    <span>{{ ucfirst(str_replace('_', ' ', $enquiry->space_type)) }}</span>
                </p>

                <!-- People Count -->
                <p>
                    <img class="pe-1" src="{{ asset('user-dash-img/step-icon-2.svg') }}" alt="People Count"> 
                    <span>{{ $enquiry->people_count }} people</span>
                </p>

                <!-- Duration -->
                <p>
                    <img class="pe-1" src="{{ asset('user-dash-img/event-time.svg') }}" alt="Duration"> 
                    <span>{{ $enquiry->duration_label }}{{ $enquiry->total_price === null ? '' : ", {$enquiry->price_label}" }}</span>
                </p>

                <!-- Co working space people -->
                <p>
                    <img class="pe-1" src="{{ asset('user-dash-img/Users.svg') }}" alt="People"> 
                    <span>Other approved bookings at this time: {{ $enquiry->approvedOverlaps()->count() }}</span>
                </p>
                
            </div>

            <!-- Accept or Reject Button -->
            @can('approve_co_workspace_request')
            <div class="mt-3 d-flex gap-2 justify-content-center">
                <form action="{{ route('co-working-space.accept-enquiry', ['id' => $enquiry->id]) }}" method="post">
                    @csrf
                    <button type="submit" class="badge bg-success">Accept</button>
                </form>
                <form action="{{ route('co-working-space.reject-enquiry', ['id' => $enquiry->id]) }}" method="post">
                    @csrf
                    <button type="submit" class="badge bg-danger">Reject</button>
                </form>
                <form action="{{ route('co-working-space.in-review-enquiry', ['id' => $enquiry->id]) }}" method="post">
                    @csrf
                    <button type="submit" class="badge bg-warning">In Review</button>
                </form>
            </div>
            @endcan
        </div>
    </div>
</div>
