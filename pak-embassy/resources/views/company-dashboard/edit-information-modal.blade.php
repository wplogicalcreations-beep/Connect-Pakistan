{{-- CR-012 and CR-014: everything here is optional and can be filled in after registration --}}
<div class="modal fade" id="editInformationModal" tabindex="-1" aria-labelledby="editInformationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3 profile-edit-form" action="{{ route('company.information.update') }}">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="editInformationModalLabel">Company Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <p class="text-muted">All fields are optional.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="edit-company_type">Company Type</label>
                        <select class="form-select" id="edit-company_type" name="company_type">
                            <option value="">Select an option</option>
                            @foreach(['product' => 'Product', 'services' => 'Services', 'both' => 'Both'] as $value => $label)
                                <option value="{{ $value }}" @selected($organization->company_type === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-industry_area">Industry Area</label>
                        <select class="form-select" id="edit-industry_area" name="industry_area">
                            <option value="">Select an option</option>
                            @foreach($industryAreas as $industry)
                                <option value="{{ $industry->id }}" @selected($user->company_industry->contains('id', $industry->id))>{{ $industry->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-years_of_experience">No. of Years of Experience</label>
                        <input type="number" class="form-control" id="edit-years_of_experience" name="years_of_experience" min="0" value="{{ $organization->years_of_experience }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-no_of_staff">No. of Staff</label>
                        <input type="number" class="form-control" id="edit-no_of_staff" name="no_of_staff" min="1" value="{{ $organization->no_of_staff }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-has_company_certificate">Have Company Certificate?</label>
                        <select class="form-select" id="edit-has_company_certificate" name="has_company_certificate">
                            <option value="">Select an option</option>
                            <option value="1" @selected((string) $organization->has_company_certificate === '1')>Yes</option>
                            <option value="0" @selected((string) $organization->has_company_certificate === '0')>No</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-reference">Reference/Existing Clients</label>
                        <input type="text" class="form-control" id="edit-reference" name="reference" maxlength="255" value="{{ $organization->reference }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-no_of_projects">No. of Projects</label>
                        <input type="number" class="form-control" id="edit-no_of_projects" name="no_of_projects" min="0" value="{{ $organization->no_of_projects }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-reference_project">Reference Projects</label>
                        <input type="text" class="form-control" id="edit-reference_project" name="reference_project" maxlength="255" value="{{ $organization->reference_project }}">
                    </div>
                </div>
                <div class="text-danger mt-3 profile-edit-error" role="alert"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success rounded">Save</button>
            </div>
        </form>
    </div>
</div>
