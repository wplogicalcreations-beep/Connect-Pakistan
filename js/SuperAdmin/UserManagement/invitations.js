// Invite popup and "Resend Invitation" (CR-002), shared by the Organizations and Skilled Individuals lists.
const inviteTable = $('#organizationUsersTable').length ? '#organizationUsersTable' : '#skilledIndividualsTable';
const inviteHeaders = { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') };

function showInviteErrors(errors) {
    $('#inviteForm').find('input, select').each(function () {
        const message = errors[this.name]?.[0];
        $(this).toggleClass('is-invalid', !!message).siblings('.invalid-feedback').text(message || '');
    });
}

$('#inviteForm').on('submit', function (e) {
    e.preventDefault(); // Enter key
    $('#sendInviteBtn').trigger('click');
});

$('#exampleModalToggle3').on('hidden.bs.modal', function () {
    $('#inviteForm')[0].reset();
    showInviteErrors({});
});

$('#sendInviteBtn').on('click', function () {
    const button = $(this);
    if (button.prop('disabled')) return;
    button.prop('disabled', true);
    showInviteErrors({});

    $.ajax({
        url: inviteUrl,
        type: 'POST',
        data: new FormData($('#inviteForm')[0]),
        processData: false,
        contentType: false,
        headers: inviteHeaders,
        success: function (response) {
            showToast(response.message);
            $('#exampleModalToggle3').modal('hide');
            loadTableHtml(inviteTable, window.location.pathname);
        },
        error: function (xhr) {
            if (xhr.status === 422 && xhr.responseJSON?.errors) {
                showInviteErrors(xhr.responseJSON.errors);
            } else {
                showToast(xhr.responseJSON?.message ?? 'Something went wrong!', 'error');
            }
        },
        complete: function () {
            button.prop('disabled', false);
        }
    });
});

$(document).on('click', '.resend-invitation', function (e) {
    e.preventDefault();
    const { url, email } = this.dataset;

    Swal.fire({
        title: 'Resend Invitation?',
        text: `A new link will be sent to ${email}. The earlier link will stop working.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Resend'
    }).then((result) => {
        if (!result.isConfirmed) return;
        $.ajax({
            url: url,
            type: 'POST',
            headers: inviteHeaders,
            success: function (response) {
                showToast(response.message);
                loadTableHtml(inviteTable, window.location.pathname);
            },
            error: function (xhr) {
                showToast(xhr.responseJSON?.message ?? 'Something went wrong!', 'error');
            }
        });
    });
});
