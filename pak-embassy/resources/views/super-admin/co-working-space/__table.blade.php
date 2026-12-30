<div class="col-md-12">
    <div class="table-responsive view-table cow-worker-table">
        <table class="table table-striped table-hover">
            <thead class="table-light">
            <tr>
                <th class="sortable" data-sort="space-id">Space ID <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-name">Title <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-facility">Facility <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-type">Type <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-email">Email <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-phone">Phone Number <img class="sort-arrow" src="images/sort-arrow.svg"
                                      alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-price">Rental Price <img class="sort-arrow" src="images/sort-arrow.svg" alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-people">No. of Seats <img class="sort-arrow" src="images/sort-arrow.svg"
                                alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-availability">Availability <img class="sort-arrow" src="images/sort-arrow.svg"
                                alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="new-requests" data-no-export>New Requests <img class="sort-arrow" src="images/sort-arrow.svg"
                                alt="Sort Arrow">
                </th>
                <th class="sortable" data-sort="space-action">Action <img class="sort-arrow" src="images/sort-arrow.svg"
                                alt="Sort Arrow">
                </th>

            </tr>

            </thead>
            <tbody id="coWorkingSpaceTable">
                @forelse($coWorkingSpaces as $space)
                    @include('super-admin.co-working-space.single-space-row')
                @empty
                    <tr>
                        <td colspan="11" class="text-center">No record found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<x-pagination :items="$coWorkingSpaces" />

@include('super-admin.co-working-space.modal')
