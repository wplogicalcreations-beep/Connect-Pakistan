<script>
    $(function () {
        const $form = $('#editProductsForm');
        const $error = $('#editProductsError');
        const $save = $form.find('[type="submit"]');

        $('#addProductRow').on('click', function () {
            $('#productRows').append($('#productRowTemplate').html());
        });

        $form.on('click', '.remove-product-row', function () {
            $(this).closest('.product-row').remove();
        });

        $form.on('submit', function (e) {
            e.preventDefault();
            $error.text('');
            $save.prop('disabled', true);

            $.ajax({
                url: @json(route('company.products.update')),
                type: 'POST',
                data: $form.serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' },
                success: function () {
                    window.location.reload();
                },
                error: function (xhr) {
                    $save.prop('disabled', false);
                    const errors = xhr.responseJSON?.errors;
                    $error.text(errors ? Object.values(errors)[0][0] : 'Your products could not be saved. Please try again.');
                }
            });
        });
    });
</script>
