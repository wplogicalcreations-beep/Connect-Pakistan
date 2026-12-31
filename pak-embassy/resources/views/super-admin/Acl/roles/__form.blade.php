@extends("layouts.master")
@section("content")
    <div class="page-content">
        <div class="page-title">
            <h3>Assign Permissions</h3>
            <div class="row">
                <div class="col-md-4 col-12 mb-2">
                    <div class="form-floating">
                        <select class="form-select" id="roleSelect" name="role" autocomplete="off" aria-label="Role select">
                            <option  value="" selected disabled>Select Role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <label for="role">Role Name</label>
                    </div>
                </div>
            </div>
        </div>
        <hr>
        <div class="page-title">
            <h3>Assign Permission to the Role</h3>
        </div>
        <form id="assignPermissionsForm" method="POST" action="{{ route('acl.assignPermissions') }}">
            @csrf
            <input type="hidden" name="role" id="hiddenRoleId">
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="selectAllPermissions" autocomplete="off" disabled>
                <label class="form-check-label fw-bold" for="selectAllPermissions">Select All</label>
                <span class="text-muted ms-2" id="permissionsSelected" aria-live="polite">Select a role to see its permissions</span>
            </div>
            <div class="row g-3 align-items-stretch">
                @foreach($modules as $module)
                    <div class="col-md-4 d-flex mb-2">
                        <div class="card permission-card border-0 p-3 flex-grow-1">
                            <h5 class="fw-bold">{{ ucfirst(str_replace('_', ' ', $module->name)) }}</h5>
                            @foreach($module->permissions as $permission)
                                <div class="form-check">
                                    <input 
                                        type="checkbox" 
                                        class="form-check-input" 
                                        name="permissions[]" 
                                        value="{{ $permission->name }}"
                                        id="perm_{{ $permission->id }}"
                                        {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }}
                                        autocomplete="off"
                                        disabled
                                    >
                                    <label class="form-check-label" for="perm_{{ $permission->id }}">
                                        {{ str_replace('_', ' ', $permission->name) }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="col-md-12 text-end">
                <a type="button" class="btn btn-outline-secondary my-3 button-style" href="role.html">Close</a>
                @can('edit_permissions')
                <button type="submit" class="btn btn-common-bg my-3" id="savePermissionsBtn" disabled>Save</button>
                @endcan
            </div>
        </form>
    </div>

    @section("js-file")
        <script>
            const canEditPermissions = @json(auth()->user()->can('edit_permissions'));
            const hiddenRoleId = document.getElementById('hiddenRoleId');
            const selectAll = document.getElementById('selectAllPermissions');
            const saveButton = document.getElementById('savePermissionsBtn');
            const permissionBoxes = [...document.querySelectorAll('input[name="permissions[]"]')];

            function refreshSelectAll() {
                const selected = permissionBoxes.filter(box => box.checked).length;
                selectAll.checked = selected > 0 && selected === permissionBoxes.length;
                selectAll.indeterminate = selected > 0 && selected < permissionBoxes.length;
                document.getElementById('permissionsSelected').textContent =
                    `${selected} of ${permissionBoxes.length} selected`;
            }

            function setPermissionsEnabled(enabled) {
                [selectAll, saveButton, ...permissionBoxes].forEach(field => {
                    if (field) field.disabled = !(enabled && canEditPermissions);
                });
            }

            selectAll.addEventListener('change', function () {
                permissionBoxes.forEach(box => { box.checked = this.checked; });
                refreshSelectAll();
            });
            permissionBoxes.forEach(box => box.addEventListener('change', refreshSelectAll));

            document.getElementById('assignPermissionsForm')?.addEventListener('submit', function(e) {
                e.preventDefault();
                let errorMessage = null;
                if (!hiddenRoleId.value) {
                    errorMessage = 'Please select a role first.';
                }
                if (errorMessage) {
                    if (typeof showToast === 'function') {
                        showToast(errorMessage);
                    } else {
                        alert(errorMessage);
                    }
                    return;
                }
                if (!permissionBoxes.some(box => box.checked)
                    && !confirm('This will remove every permission from this role. Continue?')) {
                    return;
                }

                let form = $(this);
                let formData = new FormData(this);

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(data) {
                        if (data.success) {
                            if (typeof showToast === 'function') {
                                showToast('Permissions updated successfully!');
                            } else {
                                alert('Permissions updated successfully!');
                            }
                        } else {
                            if (typeof showToast === 'function') {
                                showToast('Something went wrong');
                            } else {
                                alert('Something went wrong');
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                        alert('Error submitting form');
                    }
                });
            });

            $('#roleSelect').on('change', function () {
                const selectedRole = $(this).val();

                // Clear and lock the boxes until this role's own permissions are loaded,
                // so the previous role's ticks can never be saved on the new one.
                hiddenRoleId.value = '';
                permissionBoxes.forEach(box => { box.checked = false; });
                setPermissionsEnabled(false);
                refreshSelectAll();

                $.ajax({
                    url: "{{ route('roles.getPermissions') }}",
                    type: "GET",
                    data: { role: selectedRole },
                    success: function (response) {
                        if ($('#roleSelect').val() !== selectedRole) return; // another role was picked meanwhile

                        response.permissions.forEach(function (perm) {
                            $('#perm_' + perm.id).prop('checked', true);
                        });
                        hiddenRoleId.value = selectedRole;
                        setPermissionsEnabled(true);
                        refreshSelectAll();
                    },
                    error: function (xhr) {
                        console.error("Error:", xhr.responseText);
                        showToast('Could not load the permissions of this role. Please try again.', 'error');
                    }
                });
            });
        </script>
    @endsection
@endsection