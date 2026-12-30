{{-- CR-002: say so when a sign-up step cannot be saved, e.g. the page was left open too long --}}
<script>
    $(document).ajaxError(function (event, xhr) {
        if (xhr.status === 422) return; // shown next to the field
        const ended = [401, 403, 419].includes(xhr.status);
        Swal.fire({
            icon: 'warning',
            title: ended ? 'Please open your link again' : 'Something went wrong',
            text: ended
                ? 'Your session has ended. Please open the link in your invitation email again; the steps you completed are saved. If the link no longer works, contact the Embassy.'
                : 'Your details could not be saved. Please check your connection and try again.'
        });
    });
</script>
