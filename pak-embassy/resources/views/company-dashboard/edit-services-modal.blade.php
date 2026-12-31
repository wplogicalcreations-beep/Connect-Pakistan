{{-- CR-012 and CR-013: services are optional and can be filled in after registration --}}
<div class="modal fade" id="editServicesModal" tabindex="-1" aria-labelledby="editServicesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3 profile-edit-form" action="{{ route('company.services.update') }}">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="editServicesModalLabel">Service Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <p class="text-muted">All fields are optional.</p>
                <div class="row g-3">
                    <fieldset class="col-md-6">
                        <legend class="form-label fs-6">Service Domain</legend>
                        <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                            @foreach($serviceDomains as $option)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit-service_domains-{{ $option->id }}" name="service_domains[]" value="{{ $option->id }}" @checked($user->service_domains->contains('id', $option->id))>
                                    <label class="form-check-label" for="edit-service_domains-{{ $option->id }}">{{ $option->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="col-md-6">
                        <legend class="form-label fs-6">Service Skills</legend>
                        <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                            @foreach($skills as $option)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit-skills-{{ $option->id }}" name="skills[]" value="{{ $option->id }}" @checked($user->skills->contains('id', $option->id))>
                                    <label class="form-check-label" for="edit-skills-{{ $option->id }}">{{ $option->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-ip">IP on Implement Methodologies</label>
                        <input type="text" class="form-control" id="edit-ip" name="ip" maxlength="255" value="{{ $organization->ip }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit-staff_certification">Certifications of Staff</label>
                        <input type="text" class="form-control" id="edit-staff_certification" name="staff_certification" maxlength="255" value="{{ $organization->staff_certification }}">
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
