<div class="col-lg-8 col-md-12">
    <x-filter-search-box :columns="['name', 'company_type', 'no_of_staff']" tableId="organizationUsersTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-4 col-md-12 my-3 mt-md-0 text-end btn-resp">
    <x-export-buttons title="Organizations" filename="organizations" class="mb-md-2" />
    @can('manage_organization_users')
    <button type="button" class="btn btn-outline-secondary border-2 button-style mb-md-2"  data-bs-target="#exampleModalToggle3"
            data-bs-toggle="modal" data-bs-dismiss="modal">Invite Organization</button>
    <a href="{{ route('organizations.create') }}" class="btn btn-common-bg">+ Add Organization</a>
    @endcan
</div>
