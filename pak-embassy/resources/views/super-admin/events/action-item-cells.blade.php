{{-- Data cells of one action item, used by the listing and the export (see ActionItem::EXPORT_COLUMNS). --}}
<td>{{ $item->event?->name ?? '-' }}</td>
<td>{{ $item->action ?? '-' }}</td>
<td>{{ $item->description ?? '-' }}</td>
<td>{{ $item->assignedUser?->display_name ?? '-' }}</td>
<td>{{ $item->due_date?->format('d/m/Y') ?? '-' }}</td>
<td><span class="badge {{ $item->getStatusBadgeClass() }}">{{ $item->getStatusLabel() }}</span></td>
<td>{{ $item->comment ?? '---' }}</td>
<td><span class="badge {{ $item->is_lead ? 'bg-success' : 'bg-secondary' }}">{{ $item->is_lead ? 'Yes' : 'No' }}</span></td>
<td>{{ $item->lead_description ?? '-' }}</td>
