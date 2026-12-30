// AJAX pagination (shared helper in url-utils.js)
bindAjaxPagination("#coWorkingSpaceTable");

let sortDirection = {};
$(document).on('click', '.sortable', function() {
    const column = $(this).data('sort');
    const tableRows = $('#coWorkingSpaceTable tr:visible').toArray();
    sortDirection[column] = !sortDirection[column];
    tableRows.sort((a, b) => {
        const aText = $(a).find(`.${getClassForColumn(column)}`).text().toLowerCase().trim();
        const bText = $(b).find(`.${getClassForColumn(column)}`).text().toLowerCase().trim();

        if (aText < bText) return sortDirection[column] ? -1 : 1;
        if (aText > bText) return sortDirection[column] ? 1 : -1;
        return 0;
    });
    $('#coWorkingSpaceTable').append(tableRows);
});
function getClassForColumn(column) {
    switch (column) {
        case 'space-id': return 'space-id';
        case 'space-name': return 'space-name';
        case 'space-email': return 'space-email';
        case 'space-phone': return 'space-phone';
        case 'space-price': return 'space-price';
        case 'space-facility': return 'space-facility';
        case 'space-type': return 'space-type';
        case 'space-people': return 'space-people';
        case 'space-availability': return 'space-availability';
        default: return '';
    }
}

$(document).on('change', '.form-select', function() {
    let perPage = $(this).val();
    let url = window.location.origin + window.location.pathname + '?per_page=' + perPage;
    fetchSpaces(url);
});

function fetchSpaces(url) {
    $.ajax({
        url: url,
        type: 'GET',
        success: function(response) {
            $('#coWorkingSpaceTable').html($(response).find('#coWorkingSpaceTable').html());
            $('.pagination').html($(response).find('.pagination').html());
        },
        error: function() {
            // alert('Failed to load data');
        }
    });
}