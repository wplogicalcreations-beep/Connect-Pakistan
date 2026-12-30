{{-- CR-014: the number of projects is optional at sign-up, so the company can fill it in here later --}}
<div class="modal fade" id="editProjectsModal" tabindex="-1" aria-labelledby="editProjectsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content rounded-3 profile-edit-form" id="editProjectsForm" action="{{ route('company.projects.update') }}">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="editProjectsModalLabel">Project Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <label class="form-label" for="projectCount">No. of Projects (Optional)</label>
                <input type="number" class="form-control mb-3" id="projectCount" name="no_of_projects" min="0" step="1" value="{{ $organization->no_of_projects }}">
                <label class="form-label" for="projectReferences">Reference Projects (Optional)</label>
                <input type="text" class="form-control" id="projectReferences" name="reference_project" maxlength="255" value="{{ $organization->reference_project }}">
                <div class="text-danger mt-3 profile-edit-error" role="alert"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success rounded">Save</button>
            </div>
        </form>
    </div>
</div>
