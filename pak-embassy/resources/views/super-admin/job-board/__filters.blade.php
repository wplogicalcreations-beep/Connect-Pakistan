<div class="col-12 col-md-12 ps-4">
    <x-filter-search-box :columns="['title', 'job_type', 'work_mode', 'expert_level', 'posting_date']" tableId="jobsBoardTable" paginationContainer="pagination-container" />
</div>
<div class="col-12 text-end mb-3 pe-4 btn-resp">
    <x-export-buttons title="Job Board" filename="job-board" />
</div>
