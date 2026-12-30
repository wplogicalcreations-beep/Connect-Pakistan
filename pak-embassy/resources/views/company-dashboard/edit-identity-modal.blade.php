{{-- CR-012: optional details; the name, email, company type and SECP number are changed by the Embassy only --}}
<div class="modal fade" id="editIdentityModal" tabindex="-1" aria-labelledby="editIdentityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3 profile-edit-form" action="{{ route('company.identity.update') }}">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="editIdentityModalLabel">Company Identity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <p class="text-muted">All fields are optional. To change your organization name, email or SECP number, please contact the Embassy.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="edit-website_url">Website URL</label>
                        <input type="url" class="form-control" id="edit-website_url" name="website_url" maxlength="255" placeholder="https://example.com" value="{{ $organization->website_url }}">
                    </div>
                    @if($organization->organization_type !== 'KSA')
                    <div class="col-md-6">
                        <label class="form-label" for="edit-pseb_registration_number">PSEB Registration No.</label>
                        <input type="text" class="form-control" id="edit-pseb_registration_number" name="pseb_registration_number" maxlength="255" value="{{ $organization->pseb_registration_number }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-pasha_registration_number">PASHA Registration No.</label>
                        <input type="text" class="form-control" id="edit-pasha_registration_number" name="pasha_registration_number" maxlength="255" value="{{ $organization->pasha_registration_number }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-has_ksa_registered_company">Registered Company in KSA?</label>
                        <select class="form-select" id="edit-has_ksa_registered_company" name="has_ksa_registered_company">
                            <option value="">Select an option</option>
                            <option value="1" @selected((string) $organization->has_ksa_registered_company === '1')>Yes</option>
                            <option value="0" @selected((string) $organization->has_ksa_registered_company === '0')>No</option>
                        </select>
                    </div>
                    @endif
                    <div class="col-md-6">
                        <label class="form-label" for="edit-ceo_name">Name of CEO</label>
                        <input type="text" class="form-control" id="edit-ceo_name" name="ceo_name" maxlength="255" value="{{ $organization->ceo_name }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-ceo_contact">CEO’s Contact No.</label>
                        <input type="text" class="form-control" id="edit-ceo_contact" name="ceo_contact" maxlength="12" placeholder="9665XXXXXXXX" value="{{ $organization->ceo_contact }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-saudi_entity_name">Name of KSA Entity</label>
                        <input type="text" class="form-control" id="edit-saudi_entity_name" name="saudi_entity_name" maxlength="255" value="{{ $organization->saudi_entity_name }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-representative_name">Company Representative Name</label>
                        <input type="text" class="form-control" id="edit-representative_name" name="representative_name" maxlength="255" value="{{ $organization->representative_name }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-representative_contact">Company Representative No.</label>
                        <input type="text" class="form-control" id="edit-representative_contact" name="representative_contact" maxlength="12" placeholder="9665XXXXXXXX" value="{{ $organization->representative_contact }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-representative_email">Representative Email</label>
                        <input type="email" class="form-control" id="edit-representative_email" name="representative_email" maxlength="255" value="{{ $organization->representative_email }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-company_logo">Company Logo (leave empty to keep the current one)</label>
                        <input type="file" class="form-control" id="edit-company_logo" name="company_logo" accept=".jpg,.jpeg,.png,.webp">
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
