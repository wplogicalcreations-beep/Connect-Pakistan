<div class="col-lg-8 col-md-12">
    <x-filter-search-box :columns="['space_id', 'name', 'email', 'phone', 'starting_price', 'month_rentals', 'people']" tableId="coWorkingSpaceTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-4 col-md-12 text-end my-3 mt-md-0 pe-4 btn-resp">
   <x-export-buttons title="Co-Working Spaces" filename="co-working-spaces" class="mb-md-2" />
    @can('create_co_workspace')
    <button type="button" class="btn btn-common-bg mb-md-2"><a href="{{url('create-co-working-space')}}">+ Add New Space</a></button>
    @endcan
</div>
