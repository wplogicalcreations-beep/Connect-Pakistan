<tr id="space-request-{{ $request->id }}">
    <td class="request-request-id">#{{ $request->id }}</td>
    <td class="request-space-name">{{ $request->first_name }} {{ $request->last_name }}</td>
    <td class="request-space-email">{{ $request->email }}</td>
    <td class="request-space-phone">{{ $request->phone_number }}</td>
    <td class="request-company">{{ $request->company_name ?? '-' }}</td>
    <td class="request-space-people-count">{{ $request->people_count }}</td>
    <td class="request-space-start-date">{{ $request->start_label }}</td>
    <td class="request-end">{{ $request->end_label }}</td>
    <td class="request-duration">{{ $request->duration_label }}</td>
    <td class="request-price">{{ $request->price_label }}</td>
    <td class="text-end request-space-status"><span class="badge {{ $request->status_badge }} p-2">{{ $request->status_label }}</span></td>
    <td>
        <div class="dropdown">
            <a class="btn btn-primary btn-sm dropdown-toggle" href="#" role="button"
            data-bs-toggle="dropdown" aria-expanded="false">
                Select
            </a>

            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); openEnquiryModal('{{ route('co-working-space.enquiry', ['id' => $request->id]) }}')">
                        <img src="{{ asset('images/Bookings.svg') }}" class="me-2" alt="View-icon"> View
                    </a>
                </li>
            </ul>
        </div>
    </td>
</tr>

