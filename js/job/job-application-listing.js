$("#addSkillForm").on("submit", function (e) {
    e.preventDefault();
    let form = this;
    let formData = new FormData(form);

    $.ajax({
        url: '/skill/store',
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
        },
        success: function (response) {
            if (response.success) {
                $("#jobApplicationsTable").html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side
                $("#staticBackdropAdd").modal("hide");
                form.reset();
                showToast(response.message);
            } else {
                showToast(response.message);
            }
        },
        error: function (xhr) {
            let msg = "An error occurred while saving.";
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            showToast(msg);
        }
    });
});

$('#jobApplicationsTable').on('click', 'a[data-bs-target="#staticBackdrop"]', function () {
    const id = $(this).data('id');
    const name = $(this).data('name');
    $('#editSkillForm').attr('action', '/skills/' + id);
    $('#editSkillName').val(name);
});

$(document).ready(function () {

    let currentSkillId = null;

    // Modal open hone par id aur name set karo
    $('#staticBackdrop').on('show.bs.modal', function (event) {
        let button = $(event.relatedTarget);
        currentSkillId = button.data('id'); // id yaad rakhna
        let skillName = button.data('name');

        $('#editSkillName').val(skillName);
    });

    // Save button click par AJAX call
    $('#saveSkillBtn').on('click', function () {
        let formData = new FormData($('#editSkillForm')[0]);

        $.ajax({
            url: "/skill/update/" + encodeURIComponent(currentSkillId),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
            },
            success: function (response) {
                if (response.success) {
                    $("#jobApplicationsTable").html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side
                    $('#staticBackdrop').modal('hide');
                    showToast(response.message);
                } else {
                    showToast(response.message);
                }
            },
            error: function (xhr) {
                let msg = 'An error occurred while updating.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                showToast(msg);
            }
        });
    });

});


$(document).ready(function () {
    let deleteId = null;

    // When delete link is clicked, store ID
    $(document).on('click', '.delete-skill', function () {
        deleteId = $(this).data('id'); // skill id
    });

    // Confirm Delete button click
    $(document).on('click', '#confirmDeleteBtn', function () {
        if (deleteId) {
            $.ajax({
                url: 'skill/delete/' + deleteId,   // Adjust if your route differs
                type: 'DELETE',
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                },
                success: function (response) {
                    // Close modal
                    $('#exampleModalToggle').modal('hide');
                    // Optionally remove the row/item from DOM
                    $('#skills-' + deleteId).hide();
                    $('#exampleModalToggle2').modal('show');
                },
                error: function (xhr) {
                    alert('Something went wrong');
                }
            });
        }
    });
});

$(document).ready(function () {
    $('#staticBackdrop').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var skillId = button.data('id');
        var skillName = button.data('name');
        $('#editSkillName').val(skillName);
    });
});



// AJAX pagination, per-page, search and sort (shared helper in url-utils.js)
bindAjaxTable("#jobApplicationsTable", "search");