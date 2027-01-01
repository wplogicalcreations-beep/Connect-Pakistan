const steps = document.querySelectorAll('.step');
const stepContents = document.querySelectorAll('.step-content');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const lines = document.querySelectorAll('.line');
const form = document.getElementById('multiStepForm');

let currentStep = 1;
const totalSteps = 5;

// Fields of the booking period and their inputs
const PERIOD_FIELDS = {
    duration_type: 'duration_type',
    start_date: 'bookingStartDate',
    end_date: 'bookingEndDate',
    start_time: 'bookingStartTime',
    end_time: 'bookingEndTime'
};

const HOUR = 60 * 60 * 1000;

// Same rules as BookingRequestForm.php. Dates are handled as UTC, so that the
// clock changes of the visitor's own country do not add or remove an hour.
function bookingPeriod() {
    const value = field => document.getElementById(PERIOD_FIELDS[field]).value;
    const type = document.querySelector('input[name="duration_type"]:checked');
    const errors = {};
    if (!type) errors.duration_type = 'Please select hours or days';
    if (!value('start_date')) errors.start_date = 'Please select a start date';
    if (!value('end_date')) errors.end_date = 'Please select an end date';
    if (!value('start_time')) errors.start_time = 'Please select a start time';
    if (!value('end_time')) errors.end_time = 'Please select an end time';
    if (value('start_date') && value('end_date') && value('end_date') < value('start_date')) {
        errors.end_date = 'The end date cannot be before the start date';
    }
    if (Object.keys(errors).length) return { errors };

    const start = Date.parse(`${value('start_date')}T${value('start_time')}Z`);
    const end = Date.parse(`${value('end_date')}T${value('end_time')}Z`);
    const nowInRiyadh = Date.now() + 3 * HOUR;
    if (start <= nowInRiyadh) errors.start_date = 'The booking must start in the future';
    else if (end <= start) errors.end_time = 'The end time must be after the start time';
    else if (type.value === 'hours' && end - start < HOUR) errors.end_time = 'The shortest booking is 1 hour';
    const lastDay = document.getElementById('bookingEndDate').max;
    if (lastDay && value('end_date') > lastDay) {
        errors.end_date = 'This space can be booked until ' + new Date(lastDay).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
    }
    if (Object.keys(errors).length) return { errors };

    const count = type.value === 'days'
        ? (Date.parse(value('end_date')) - Date.parse(value('start_date'))) / (24 * HOUR) + 1
        : (end - start) / HOUR;
    const price = type.dataset.price === '' ? null : count * Number(type.dataset.price);
    return {
        errors,
        text: `${value('start_date')} ${value('start_time')} to ${value('end_date')} ${value('end_time')}`,
        duration: `${count} ${count === 1 ? type.value.slice(0, -1) : type.value}`,
        price: price === null ? '-' : 'SAR ' + price.toLocaleString('en-US', { minimumFractionDigits: price % 1 ? 2 : 0, maximumFractionDigits: 2 })
    };
}

function showPeriodError(field, message) {
    document.getElementById(PERIOD_FIELDS[field] + '_error').textContent = message;
    document.getElementById(PERIOD_FIELDS[field])?.classList.toggle('is-invalid', message !== '');
}

function validateBookingPeriod() {
    const { errors } = bookingPeriod();
    Object.keys(PERIOD_FIELDS).forEach(field => showPeriodError(field, errors[field] || ''));
    return Object.keys(errors).length === 0;
}

// Work out the duration and price again after each change
document.querySelectorAll('input[name="duration_type"], ' + Object.values(PERIOD_FIELDS).slice(1).map(id => '#' + id).join(', ')).forEach(input => {
    input.addEventListener('change', () => {
        const endDate = document.getElementById('bookingEndDate');
        const startDate = document.getElementById('bookingStartDate');
        // While a year is being typed the date is already complete, e.g. in the year 0002: wait for a real one
        if (input === startDate && startDate.value >= startDate.min) {
            endDate.min = startDate.value;
            if (!endDate.value) endDate.value = startDate.value;
        }
        const { errors, duration, price } = bookingPeriod();
        document.getElementById('bookingDuration').value = duration || '-';
        document.getElementById('bookingPrice').value = price || '-';
        // Do not complain about fields that are still empty
        Object.entries(PERIOD_FIELDS).forEach(([field, id]) => showPeriodError(field, document.getElementById(id)?.value ? errors[field] || '' : ''));
    });
});

// Function to display validation errors from backend
function displayValidationErrors(errors) {
    console.log('Displaying validation errors:', errors);

    // Clear all previous errors first
    clearAllErrors();

    // The dates and times are on step 3
    if (Object.keys(errors).some(field => PERIOD_FIELDS[field])) {
        currentStep = 3;
        showStep(currentStep);
    }

    // The space became unavailable while the form was open; there is no field to show it on
    if (errors.coworking_space_id) alert(errors.coworking_space_id[0]);

    for (const [field, errorMessages] of Object.entries(errors)) {
        // Convert field name to match our field IDs
        let fieldId = field;
        if (field === 'first_name') fieldId = 'firstName';
        else if (field === 'last_name') fieldId = 'lastName';
        else if (field === 'phone_number') fieldId = 'phone_number';
        else if (PERIOD_FIELDS[field]) fieldId = PERIOD_FIELDS[field];
        else if (field === 'company_name') fieldId = 'company';
        else if (field === 'people_count') fieldId = 'people_count';
        else if (field === 'space_type') fieldId = 'space_type';
        else if (field === 'terms') fieldId = 'termsCheck';
        
        console.log('Looking for field with ID:', fieldId);

        if (PERIOD_FIELDS[field]) {
            showPeriodError(field, errorMessages[0]);
            continue;
        }

        const fieldElement = document.getElementById(fieldId);
        if (fieldElement) {
            // Use the validation system's showFieldError function
            if (typeof showFieldError === 'function') {
                showFieldError(fieldId, errorMessages[0]);
            } else {
                // Fallback to direct error display
                const errorElement = document.getElementById(fieldId + '_error');
                if (errorElement) {
                    errorElement.textContent = errorMessages[0];
                    fieldElement.classList.remove('is-valid');
                    fieldElement.classList.add('is-invalid');
                }
            }
            console.log('Error displayed for field:', field, 'in element:', fieldId);
        } else {
            console.log('Field element not found for field:', field, 'with ID:', fieldId);
        }
    }
}

function showStep(step) {
    stepContents.forEach(content => {
        content.classList.toggle('active', Number.parseInt(content.dataset.step) === step);
    });

    steps.forEach(s => {
        const sNum = Number.parseInt(s.dataset.step);
        s.classList.remove('active', 'completed');
        if (sNum < step) s.classList.add('completed');
        if (sNum === step) s.classList.add('active');
    });

    lines.forEach((line, index) => {
        line.style.backgroundColor = index < step - 1 ? '#14532d' : '#e5e7eb';
    });

    if (step === 4) {
        nextBtn.textContent = 'Submit →';
    } else if (step === 5) {
        nextBtn.textContent = 'Finish';
        updateSummary();
    } else {
        nextBtn.textContent = 'Continue →';
    }

    prevBtn.disabled = (step === 1 || step === 5);
    prevBtn.style.opacity = (step === 1 || step === 5) ? '0' : '1';
}

// validateStep function is now handled by booking-form-validation.js
// This function will be overridden by the validation system

function updateSummary() {
    // Update the summary in step 5
    const peopleCount = document.querySelector('input[name="people_count"]:checked');
    const spaceType = document.querySelector('input[name="space_type"]:checked');
    const period = bookingPeriod();

    if (peopleCount) {
        const value = peopleCount.value;
        let text = '';
        if (value === '1') text = '1 person';
        else if (value === '2') text = '2 people';
        else if (value === '3-4') text = '3-4 people';
        else if (value === '5-9') text = '5-9 people';
        else if (value === '10-19') text = '10-19 people';
        else if (value === '20-49') text = '20-49 people';
        else if (value === '50-99') text = '50-99 people';
        else if (value === '100+') text = '100+ people';
        document.getElementById('summaryPeople').textContent = text;
    }

    if (spaceType) {
        document.getElementById('summarySpaceType').textContent =
            document.querySelector(`label[for="${spaceType.id}"] .caption`).textContent;
    }

    if (period.text) {
        document.getElementById('summaryDuration').textContent = period.duration + (period.price === '-' ? '' : ', ' + period.price);
        document.getElementById('summaryDate').textContent = period.text;
    }
}

nextBtn.addEventListener('click', async () => {
    if (currentStep === 4) {
        // Validate step 4 before submitting
        if (validateStep(currentStep)) {
            // Submit the form via AJAX, once: a second click would be refused as a repeated request
            nextBtn.disabled = true;
            try {
                const formData = new FormData(form);

                // Debug: Log form data
                console.log('Form data being sent:');
                for (let [key, value] of formData.entries()) {
                    console.log(key + ': ' + value);
                }

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                console.log('Response status:', response.status);
                console.log('Response data:', data);

                if (response.ok) {
                    // Success - proceed to step 5
                    currentStep++;
                    showStep(currentStep);
                } else {
                    // Show validation errors
                    if (data.errors) {
                        console.log('Backend validation errors:', data.errors);
                        displayValidationErrors(data.errors);
                    }
                }
            } catch (error) {
                console.error('Form submission error:', error);
                // Show a generic error message
                alert('An error occurred while submitting the form. Please try again.');
            } finally {
                nextBtn.disabled = false;
            }
        }
    } else if (currentStep === totalSteps) {
        // Final step: close the modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('stepModal'));
        modal.hide();
        // Reset form and redirect or show success message
        form.reset();
        window.location.reload(); // Or redirect to a success page
    } else {
        // Validate current step before proceeding
        if (validateStep(currentStep)) {
            currentStep++;
            showStep(currentStep);
        }
    }
});

prevBtn.addEventListener('click', () => {
    if (currentStep > 1) {
        currentStep--;
        showStep(currentStep);
    }
});

// Function to verify all error elements exist
function verifyErrorElements() {
    const requiredErrorIds = [
        'coworking_space_error',
        'people_count_error',
        'space_type_error',
        'duration_type_error',
        'first_name_error',
        'last_name_error',
        'phone_number_error',
        'email_error',
        'company_error',
        'terms_error'
    ];

    console.log('Verifying error elements exist:');
    requiredErrorIds.forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            console.log('✓ Found:', id);
        } else {
            console.log('✗ Missing:', id);
        }
    });
}

// Reset on modal open
document.getElementById('stepModal').addEventListener('show.bs.modal', () => {
    currentStep = 1;
    showStep(currentStep);
    // Clear any validation errors using the new validation system
    if (typeof clearAllErrors === 'function') {
        clearAllErrors();
    } else {
        // Fallback to old method
        document.querySelectorAll('[id$="_error"]').forEach(el => {
            el.textContent = '';
        });
    }
    // Verify all error elements exist
    setTimeout(verifyErrorElements, 100);
});

// Ensure only one checkbox is selected at a time
document.querySelectorAll('input[type="radio"][name="space_type"]').forEach(radio => {
    radio.addEventListener('change', function () {
        if (this.checked) {
            document.querySelectorAll('input[type="radio"][name="space_type"]').forEach(r => {
                if (r !== this) r.checked = false;
            });
        }
    });
});
