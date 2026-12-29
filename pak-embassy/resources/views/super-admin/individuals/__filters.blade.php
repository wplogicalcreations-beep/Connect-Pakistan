<div class="col-lg-8 col-md-12">
    <x-filter-search-box :columns="['name']" tableId="skilledIndividualsTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-4 col-md-12 text-end my-3 mt-md-0 pe-4 btn-resp">
    <x-export-buttons title="Skilled Individuals" filename="skilled-individuals" class="mb-md-2" />
    @can('manage_individual_users')
    <a href="{{ route('skilled_individuals.create') }}" class="btn btn-common-bg me-2 mb-md-2">+ Add Individual</a>
    <button type="button" class="btn btn-outline-secondary mb-md-2" data-bs-target="#exampleModalToggle3"
            data-bs-toggle="modal" data-bs-dismiss="modal">Invite User</button>
    @endcan
</div>
