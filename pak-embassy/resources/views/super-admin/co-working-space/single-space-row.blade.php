<tr id="space-{{ $space->id }}">
    <td class="space-id">{{ $space->space_id ?? '-' }}</td>
    <td class="space-name">{{ $space->name }}</td>
    <td class="space-facility">{{ $space->facility_name ?? '-' }}</td>
    <td class="space-type">{{ $space->space_type ?? '-' }}</td>
    <td class="space-email">{{ $space->email }}</td>
    <td class="space-phone">{{ $space->phone }}</td>
    <td class="space-price">{{ $space->price_label }}</td>
    <td class="space-people text-center">{{ $space->people }}</td>
    <td class="space-availability"><x-availability-badge :space="$space" class="p-2"/></td>
    <td class="new-requests text-center">
        @if($space->newRequestsCount() > 0)
            <span class="badge bg-warning text-dark p-2">{{ $space->newRequestsCount() }}</span>
        @else
            <span class="text-muted">0</span>
        @endif
    </td>
    <td>
        <div class="dropdown">
            <a class="btn btn-primary btn-sm dropdown-toggle" href="#" role="button"
                data-bs-toggle="dropdown" aria-expanded="false">
                Select
            </a>

            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item"
                        href="{{ route('co-working-space.show',['space' => $space->id]) }}">
                        <img src="{{ asset('images/Bookings.svg') }}" class="me-2" alt="View-icon">View
                    </a>
                </li>
                @can('edit_co_workspace')
                <li>
                    <a class="dropdown-item" href="{{ route('co-working-space.edit', $space) }}">
                        <img src="{{ asset('images/edit.svg') }}" class="me-2" alt="Edit-icon">Edit
                    </a>
                </li>
                <li>
                    @if($space->is_available && !$space->isWithinDates())
                    <a class="dropdown-item" href="{{ route('co-working-space.edit', $space) }}#availableFrom"><i class="fa-solid fa-calendar-days me-2"></i>Change Booking Dates</a>
                    @else
                    <form method="POST" action="{{ route('co-working-space.availability', $space) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_available" value="{{ $space->is_available ? 0 : 1 }}">
                        <a class="dropdown-item" href="#" role="button" onclick="event.preventDefault(); this.closest('form').submit();"><i class="fa-solid {{ $space->is_available ? 'fa-circle-xmark' : 'fa-circle-check' }} me-2"></i>Mark as {{ $space->is_available ? 'Not Available' : 'Available' }}</a>
                    </form>
                    @endif
                </li>
                @endcan
                @can('view_co_workspace_request')
                <li>
                    <a class="dropdown-item"
                        href="{{ route('co-working-space.requests', $space) }}">
                        <img src="{{ asset('images/Bookings.svg') }}" class="me-2" alt="Requests-icon">Requests
                    </a>
                </li>
                @endcan
                @can('delete_co_workspace')
                <li>
                    <form method="POST" action="{{ route('co-working-space.destroy', $space) }}">
                        @csrf
                        @method('DELETE')
                        <a class="dropdown-item" href="#" role="button" onclick="event.preventDefault(); if (confirm('Delete this space? Its booking requests are kept.')) this.closest('form').submit();">
                            <img src="{{ asset('images/delete-icon.svg') }}" class="me-2" alt="Delete-icon">Delete
                        </a>
                    </form>
                </li>
                @endcan
            </ul>
        </div>
    </td>
</tr>
