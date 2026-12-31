<div class="step-container d-none" id="step5">
    <div class="row min-vh-100 g-0">
        <!-- Left Panel -->
        <div class="col-lg-5 left-panel d-flex flex-column justify-content-center align-items-center h-50">
            <div class="text-center text-white w-100">
                <img src="{{asset('img/Frame14.png')}}" alt="Smartphone" class="left-image mb-4" style="object-fit: fill; height: 72%;">
            </div>
        </div>

        <!-- Right Panel -->
        <div class="col-lg-5 right-panel d-flex justify-content-center">
            <div class="row justify-content-center align-items-center">
                <div class="col-md-12">
                    <div class="form-container form-container-custom">
                        <h2 class="form-title mb-4">Setup Passcode</h2>

                        <!-- Form -->
                        <form id="form-step5" class="passcodeForm">
                            @csrf
                            <div class="mb-4" style="max-width: 400px;">
                                <label for="ds-current_employer" class="form-label">Company Name <span class="text-danger">*</span></label>
                                <input id="ds-current_employer" type="text" name="current_employer" class="form-control" placeholder="Company Name" maxlength="255" required aria-describedby="current_employer_help current_employer_error">
                                <div id="current_employer_help" class="form-text">If you do not work for a company, type "None".</div>
                                <div id="current_employer_error" class="text-danger small mt-1"></div>
                            </div>

                            <div class="mb-4">
                                <label for="ds-passcode-group1-digit1" class="form-label">Enter Passcode</label>
                                <div class="passcode-inputs">
                                    <input id="ds-passcode-group1-digit1" aria-label="Enter Passcode digit 1" type="text" class="passcode-digit" maxlength="1" data-index="0">
                                    <input aria-label="Enter Passcode digit 2" type="text" class="passcode-digit" maxlength="1" data-index="1">
                                    <input aria-label="Enter Passcode digit 3" type="text" class="passcode-digit" maxlength="1" data-index="2">
                                    <input aria-label="Enter Passcode digit 4" type="text" class="passcode-digit" maxlength="1" data-index="3">
                                    <input aria-label="Enter Passcode digit 5" type="text" class="passcode-digit" maxlength="1" data-index="4">
                                    <input aria-label="Enter Passcode digit 6" type="text" class="passcode-digit" maxlength="1" data-index="5">
                                </div>
                                <div id="passcode_error" class="text-danger small mt-1"></div>
                            </div>

                            <div class="mb-4">
                                <label for="ds-passcode-group2-digit1" class="form-label">Re-Enter Passcode</label>
                                <div class="passcode-inputs">
                                    <input id="ds-passcode-group2-digit1" aria-label="Re-Enter Passcode digit 1" type="text" class="passcode-digit" maxlength="1" data-index="6">
                                    <input aria-label="Re-Enter Passcode digit 2" type="text" class="passcode-digit" maxlength="1" data-index="7">
                                    <input aria-label="Re-Enter Passcode digit 3" type="text" class="passcode-digit" maxlength="1" data-index="8">
                                    <input aria-label="Re-Enter Passcode digit 4" type="text" class="passcode-digit" maxlength="1" data-index="9">
                                    <input aria-label="Re-Enter Passcode digit 5" type="text" class="passcode-digit" maxlength="1" data-index="10">
                                    <input aria-label="Re-Enter Passcode digit 6" type="text" class="passcode-digit" maxlength="1" data-index="11">
                                </div>
                                <div id="passcode_confirmation_error" class="text-danger small mt-1"></div>
                            </div>
                             <!-- Hidden inputs to store combined passcodes -->
                            <input type="hidden" name="passcode" id="passcode-hidden">
                            <input type="hidden" name="passcode_confirmation" id="passcode-confirmation-hidden">

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="termsCheck" name="termsCheck">
                                    <label class="form-check-label" for="termsCheck">
                                        I agree to all Terms, Privacy Policy and Fees
                                    </label>
                                </div>
                                <div id="termsCheck_error" class="text-danger small mt-1"></div>
                            </div>

                            <div class="mb-4" style="max-width: 400px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="disclaimer" name="disclaimer" value="1" required aria-describedby="disclaimer_error">
                                    <label class="form-check-label" for="disclaimer">
                                        {{ config('disclaimers.individual') }} <span class="text-danger">*</span>
                                    </label>
                                </div>
                                <div id="disclaimer_error" class="text-danger small mt-1"></div>
                            </div>

                            <div class="text-center mt-4">
                                <!-- <button type="button" class="btn btn-secondary btn-lg px-5 me-3"
                            onclick="prevStep(4)">Previous</button> -->
                                <button type="button" class="btn btn-primary w-100" onclick="nextStep(5)">Sign
                                    Up</button>
                            </div>
                        </form>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
