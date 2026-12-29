<tr id="lov-{{ $lov->id }}">
    <td class="sr-numbers">{{ $serialNumber }}
    </td>
    <td class="text-center dept-name">{{ $lov->name }}</td>
    <td class="text-center">
        <x-toggle-button 
            :state="$lov->is_active ?? 0" 
            :url="route('lov.update', $lov->id)"
            :id="'toggleSwitch_' . $lov->id"
            :disabled="! \App\Http\Middleware\LovPermission::allows(auth()->user(), 'edit', $type)"
        />
    </td>
    <td>
        <div>
            <div class="dropdown">
                <a class="btn btn-primary btn-sm dropdown-toggle" href="#" role="button"
                   data-bs-toggle="dropdown" aria-expanded="false">
                    Select
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if(\App\Http\Middleware\LovPermission::allows(auth()->user(), 'edit', $type))
                    <li>
                        <a class="dropdown-item" href="#"
                           data-bs-toggle="modal"
                           data-bs-target="#lovModal"
                           data-id="{{ $lov->id }}"
                           data-name="{{ $lov->name }}"
                           data-type="{{ $type }}">
                            <img src="{{ asset('images/edit.svg') }}" class="me-2" alt="edit-icon"> Edit
                        </a>
                    </li>
                    @endif
                    @if(\App\Http\Middleware\LovPermission::allows(auth()->user(), 'delete', $type))
                    <li>
                        <a class="dropdown-item delete-lov"
                           href="#"
                           data-bs-toggle="modal"
                           data-bs-target="#lovDeleteModal"
                           data-id="{{ $lov->id }}"
                           data-type="{{ $type }}">
                            <img src="{{ asset('images/delete-icon.svg') }}" class="me-2" alt="delete-icon">Delete
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
    </td>
</tr>

