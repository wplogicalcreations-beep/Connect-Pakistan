<div class="col-lg-7 col-md-12 px-2">
    <x-filter-search-box :columns="['page_name', 'heading']" tableId="knowledgeBaseTable" paginationContainer="pagination-container" />
</div>
<div class="col-lg-5 col-md-12 text-end my-3 mt-md-0 pe-4 btn-resp">
   <x-export-buttons title="Knowledge Base" filename="knowledge-base" class="mb-md-2" />
    @can('create_knowledge_base')
    <button type="button" class="btn btn-common-bg mb-md-2"><a href="{{ route('knowledge.create') }}">+ Add New Knowledge</a></button>
    @endcan
</div>
