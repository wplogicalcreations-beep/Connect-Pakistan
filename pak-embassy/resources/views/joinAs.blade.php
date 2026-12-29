<div class="modal fade" id="joinAs" tabindex="-1" aria-labelledby="joinAsTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-transparent border-0">
                <h1 class="modal-title fs-5" id="joinAsTitle">Registration by invitation</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pb-4 pt-0">
                <p>{{ \App\Http\Middleware\BlockPublicRegistration::MESSAGE }}</p>
                <a href="{{ route('contact') }}" class="btn btn-success me-2">Contact Us</a>
                <a href="{{ route('login') }}" class="btn btn-outline-success">Login</a>
            </div>
        </div>
    </div>
</div>
