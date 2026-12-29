<div class="col-lg-9 col-md-12 ps-4">
    <x-filter-search-box :columns="['name']" tableId="rolesTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-3 col-md-12 text-end my-3 mt-md-0 pe-4 btn-resp">
    @can('create_role')
    <button type="button" class="btn btn-common-bg flex-fill me-2" data-bs-toggle="modal"
            data-bs-target="#staticBackdropAdd">+ Add New Role</button>
    @endcan
</div>
<div class="col-12 text-end mb-3 pe-4 btn-resp">
    <x-export-buttons title="Roles" filename="roles" />
</div>
