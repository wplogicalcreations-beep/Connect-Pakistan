<script>
    $(function () {
        $('#addProductRow').on('click', function () {
            $('#productRows').append($('#productRowTemplate').html());
        });

        $('#editProductsForm').on('click', '.remove-product-row', function () {
            $(this).closest('.product-row').remove();
        });

        $('.profile-edit-form').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $error = $form.find('.profile-edit-error').text('');
            const $save = $form.find('[type="submit"]').prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: new FormData(this),
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' },
                success: function () {
                    window.location.reload();
                },
                error: function (xhr) {
                    $save.prop('disabled', false);
                    const errors = xhr.responseJSON?.errors;
                    $error.text(errors ? Object.values(errors)[0][0] : 'Your changes could not be saved. Please try again.');
                }
            });
        });
    });
</script>
