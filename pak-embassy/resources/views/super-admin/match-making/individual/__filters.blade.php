<div class="col-12 col-md-12 ps-4">
    <x-filter-search-box :columns="['name', 'email', 'phone']" tableId="individualMatchMakingTable" paginationContainer="pagination-container" />
</div>
<div class="col-12 text-end mb-3 pe-4 btn-resp">
    <x-export-buttons title="Matchmaking - Individuals" filename="matchmaking-individuals" />
</div>
