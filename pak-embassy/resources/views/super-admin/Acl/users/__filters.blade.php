<div class="col-lg-8 col-md-12">
    <x-filter-search-box :columns="['name', 'phone', 'email']" tableId="usersTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-4 col-md-12 text-end my-3 mt-md-0 pe-4 btn-resp">
    <x-export-buttons title="Users" filename="users" class="mb-md-2" />
    @can('create_user')
    <button type="button" class="btn btn-common-bg mb-md-2" data-bs-target="#exampleModalToggle3"
            data-bs-toggle="modal" data-bs-dismiss="modal">+ Add New User</button>
    @endcan
</div>
