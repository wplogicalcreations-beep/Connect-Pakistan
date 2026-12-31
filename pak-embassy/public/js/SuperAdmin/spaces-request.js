// AJAX pagination (shared helper in url-utils.js)
bindAjaxPagination("#spacesRequestTable");

let sortDirection = {};
$(document).on('click', '.sortable', function() {
    const column = $(this).data('sort');
    const tableRows = $('#spacesRequestTable tr:visible').toArray();
    sortDirection[column] = !sortDirection[column];
    tableRows.sort((a, b) => {
        const aText = $(a).find(`.${getClassForColumn(column)}`).text().toLowerCase().trim();
        const bText = $(b).find(`.${getClassForColumn(column)}`).text().toLowerCase().trim();

        if (aText < bText) return sortDirection[column] ? -1 : 1;
        if (aText > bText) return sortDirection[column] ? 1 : -1;
        return 0;
    });
    $('#spacesRequestTable').append(tableRows);
});
function getClassForColumn(column) {
    switch (column) {
        case 'request-id': return 'request-request-id';
        case 'request-name': return 'request-space-name';
        case 'request-email': return 'request-space-email';
        case 'request-phone': return 'request-space-phone';
        case 'request-people': return 'request-space-people-count';
        case 'request-starting-date': return 'request-space-start-date';
        case 'request-end':
        case 'request-duration':
        case 'request-price':
        case 'request-company': return column;
        case 'request-status': return 'request-space-status';
        default: return '';
    }
}

$(document).on('change', '.form-select', function() {
    let perPage = $(this).val();
    let url = window.location.origin + window.location.pathname + '?per_page=' + perPage;
    fetchSpacesRequest(url);
});

function fetchSpacesRequest(url) {
    $.ajax({
        url: url,
        type: 'GET',
        success: function(response) {
            $('#spacesRequestTable').html($(response).find('#spacesRequestTable').html());
            $('.pagination').html($(response).find('.pagination').html());
        },
        error: function() {
            // alert('Failed to load data');
        }
    });
}

function openEnquiryModal(url) {

    $.ajax({
        url: url,
        type: 'GET',
        success: function(response) {
            $('#enquiryModalContent').html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side
            $('#enquiryModal').modal('show');
        },
        error: function() {
            alert('Failed to load enquiry details.');
        }
    });
}