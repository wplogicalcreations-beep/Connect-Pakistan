@extends('layouts.master')

@section('content')
<div class="page-content">
    <div class="page-title">
        <h3>Events Report</h3>
    </div>
    <div class="card border-0 py-3 px-2">
        <div class="row">
            <div class="col-12 col-md-9 ps-4">
                <x-filter-search-box tableId="eventsTable" paginationContainer="pagination-container" />
                <x-event-mode-filter />
            </div>
            <div class="col-12 col-md-3 text-end my-3 mt-md-0 d-flex gap-2 flex-wrap">
                <x-export-buttons title="Events Report" filename="events-report" class="flex-fill" />
            </div>

            <div class="col-md-12">
                <div class="table-responsive view-table">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Sr: <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                                </th>
                                <th>Event Name <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                                </th>
                                <th>Event Type <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                                </th>
                                <th>Event Mode <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                                </th>
                                <th>Registered Users <img class="sort-arrow" src="images/sort-arrow.svg"
                                        alt="Sort Arrow">
                                </th>
                                <th>Event Date <img class="sort-arrow" src="images/sort-arrow.svg"
                                        alt="Sort Arrow">
                                </th>
                                <th>Start Time<img class="sort-arrow" src="images/sort-arrow.svg"
                                        alt="Sort Arrow">
                                </th>
                                <th>End Time<img class="sort-arrow" src="images/sort-arrow.svg"
                                        alt="Sort Arrow">
                                </th>


                                <th>Status <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                                </th>

                            </tr>

                        </thead>
                        <tbody id="eventsTable">
                            @forelse($data as $key => $event)
                            @include('super-admin.reports.events.single-event-row',
                            [
                            'event' => $event,
                            'serialNumber' => $data->firstItem() + $key
                            ])
                            @empty
                            <tr>
                                <td colspan="16" class="text-center">No record found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<x-pagination :items="$data" />
@endsection
@section('js-file')
<script>
    let table_id = "eventsTable"
</script>
<script src="{{ asset('js/pagination-util.js') }}"></script>
@endsection