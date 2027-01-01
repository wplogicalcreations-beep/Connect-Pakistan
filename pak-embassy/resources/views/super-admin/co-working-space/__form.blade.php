@php($space ??= null)
<div class="page-content page-content-ck">
    <div class="page-title">
        <h5 class="go-back" style="cursor: pointer;" onclick="window.history.back();">
            <- Go Back</h5>
    </div>

    <div class="card border-0 p-3">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <form id="coworkingSpaceForm" action="{{ $space ? route('co-working-space.update', $space) : url('co-working-space') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if($space) @method('PUT') @endif
                    @error('error')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror
                    <div class="row g-3">

                        <!-- 1- Basic Details -->
                        <h1>1- Basic Details</h1>
                        <div class="col-md-12">
                            <div class="form-floating floating-custom">
                                <input type="text"
                                       class="form-control @error('facility_name') is-invalid @enderror"
                                       id="facilityName"
                                       name="facility_name"
                                       placeholder="Facility Name" list="facilityList" autocomplete="off"
                                       value="{{ old('facility_name', $space?->facility_name) }}">
                                <label for="facilityName">Facility Name</label>
                                @error('facility_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">The building these rooms belong to. Use the same name for every room and space in it.</div>
                            <datalist id="facilityList">
                                @foreach($facilities as $facility)
                                <option value="{{ $facility->facility_name }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div class="col-md-12">
                            <div class="form-floating floating-custom">
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="spaceName"
                                       name="name"
                                       placeholder="Meeting Room No. 1"
                                       value="{{ old('name', $space?->name) }}">
                                <label for="spaceName">Room or Space Name</label>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="tel"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       id="phone"
                                       name="phone"
                                       placeholder="+96612345678"
                                       value="{{ old('phone', $space?->phone) }}">
                                <label for="phone">Phone No.</label>
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       id="email"
                                       name="email"
                                       placeholder="coworkspace@email.com"
                                       value="{{ old('email', $space?->email) }}">
                                <label for="email">Email</label>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="number"
                                       class="form-control @error('hourly_price') is-invalid @enderror"
                                       id="hourlyPrice"
                                       name="hourly_price"
                                       placeholder="Hourly Price (SAR)" step="0.01" min="0"
                                       value="{{ old('hourly_price', $space?->hourly_price) }}">
                                <label for="hourlyPrice">Hourly Price (SAR)</label>
                                @error('hourly_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="number"
                                       class="form-control @error('daily_price') is-invalid @enderror"
                                       id="dailyPrice"
                                       name="daily_price"
                                       placeholder="Daily Price (SAR)" step="0.01" min="0"
                                       value="{{ old('daily_price', $space?->daily_price) }}">
                                <label for="dailyPrice">Daily Price (SAR)</label>
                                @error('daily_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-12 mt-0">
                            <div class="form-text">Enter an hourly price, a daily price, or both.</div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="number"
                                       class="form-control @error('people') is-invalid @enderror"
                                       id="people"
                                       name="people"
                                       placeholder="50"
                                       value="{{ old('people', $space?->people) }}">
                                <label for="people">No. of Seats</label>
                                @error('people')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <select class="form-select @error('space_type') is-invalid @enderror" id="spaceType" name="space_type">
                                    <option value="" disabled @selected(!old('space_type', $space?->space_type))>Select Space Type</option>
                                    @foreach(\App\Models\CoworkingSpace::TYPES as $type)
                                    <option value="{{ $type }}" @selected(old('space_type', $space?->space_type) === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                                <label for="spaceType">Space Type</label>
                                @error('space_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="text"
                                       class="form-control @error('location') is-invalid @enderror"
                                       id="location"
                                       name="location"
                                       placeholder="Al Badeia'ah Dist., Riyadh"
                                       value="{{ old('location', $space?->location) }}">
                                <label for="location">Location</label>
                                <img src="/images/location_on.svg">
                                @error('location')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <select class="form-select @error('is_active') is-invalid @enderror" id="status" name="is_active">
                                    <option value="1">Active</option>
                                    <option value="0" @selected((string) old('is_active', (int) ($space?->is_active ?? 1)) === '0')>Pending</option>
                                </select>
                                <label for="status">Status</label>
                                @error('is_active')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="date" class="form-control @error('available_from') is-invalid @enderror" id="availableFrom" name="available_from" placeholder="Available From"
                                       value="{{ old('available_from', $space?->available_from?->format('Y-m-d')) }}">
                                <label for="availableFrom">Available From</label>
                                @error('available_from')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <input type="date" class="form-control @error('available_until') is-invalid @enderror" id="availableUntil" name="available_until" placeholder="Available To"
                                       value="{{ old('available_until', $space?->available_until?->format('Y-m-d')) }}">
                                <label for="availableUntil">Available To</label>
                                @error('available_until')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-floating floating-custom">
                                <select class="form-select @error('is_available') is-invalid @enderror" id="availability" name="is_available">
                                    <option value="1">Available</option>
                                    <option value="0" @selected((string) old('is_available', (int) ($space?->is_available ?? 1)) === '0')>Not Available</option>
                                </select>
                                <label for="availability">Availability</label>
                                @error('is_available')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- 2- Space Info -->
                        <h1 class="mt-5">2- Space Info</h1>
                        <div class="col-md-12">
                            <div class="floating-custom-common">
                                <div class="common-design">
                                    <textarea class="form-control ckeditor @error('space_overview') is-invalid @enderror"
                                              id="spaceOverview"
                                              name="space_overview">{{ old('space_overview', $space?->space_overview) }}</textarea>
                                    <label for="spaceOverview">Space Overview</label>
                                    @error('space_overview')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="floating-custom-common">
                                <div class="common-design">
                                    <textarea class="form-control ckeditor @error('space_description') is-invalid @enderror"
                                              id="spaceDescription"
                                              name="space_description">{{ old('space_description', $space?->space_description) }}</textarea>
                                    <label for="spaceDescription">Description</label>
                                    @error('space_description')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="floating-custom-common">
                                <div class="common-design">
                                    <textarea class="form-control ckeditor @error('space_amenities') is-invalid @enderror"
                                              id="spaceAmenities"
                                              name="space_amenities">{{ old('space_amenities', $space?->space_amenities) }}</textarea>
                                    <label for="spaceAmenities">Amenities</label>
                                    @error('space_amenities')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- 3- Upload Space Pictures -->
                        <h1 class="mt-5">3- Upload Space Pictures</h1>
                        <div class="col-md-12">
                            @if($space && $space->images->isNotEmpty())
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                @foreach($space->images as $picture)
                                <div class="text-center">
                                    <img src="{{ asset('storage/' . $picture->path) }}" alt="Picture {{ $loop->iteration }}" class="rounded d-block mb-1" style="width: 150px; height: 110px; object-fit: cover;">
                                    <label class="small"><input type="checkbox" name="remove_images[]" value="{{ $picture->id }}" @checked(in_array($picture->id, (array) old('remove_images', [])))> Remove</label>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            <div class="img-chose-input">
                                <label class="picture" for="picture__input">
                                    <span class="picture__image" id="picturePreview">
                                        <img src="/images/majesticons_image-line.svg" alt="Preview">
                                    </span>
                                    Upload Images
                                </label>
                                <input type="file" name="images[]" id="picture__input" accept=".jpeg,.jpg,.png,.gif" multiple>
                                <p>You can choose several photos (up to 10), in “jpeg, jpg, png, gif” format, at most 2,048 KB each</p>
                                <div id="picturesError" class="text-danger small"></div>
                                @foreach(collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->unique() as $message)
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="col-md-12 upload-btns">
                            <a href="{{ route('co-working-space.index') }}" class="btn btn-outline-secondary button-style">Cancel</a>
                            <button type="submit" class="btn btn-common-bg">{{ $space ? 'Save Changes' : 'Add Space' }}</button>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/jquery/ckeditor.js') }}"></script>
<script src="{{ asset('js/SuperAdmin/form-ckeditor.js') }}"></script>
<script>
document.getElementById('picture__input').addEventListener('change', function() {
    const preview = document.getElementById('picturePreview');
    const tooLarge = Array.from(this.files).filter((file) => file.size > 2048 * 1024).map((file) => file.name);
    document.getElementById('picturesError').textContent = tooLarge.length ? 'Larger than 2,048 KB: ' + tooLarge.join(', ') : '';
    if (tooLarge.length) this.value = '';

    preview.innerHTML = '';
    Array.from(this.files).forEach((file) => {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.style.cssText = 'max-width: 150px; max-height: 150px; margin: 4px;';
        preview.appendChild(img);
    });
});

// A double click sends the form once; a second one would be refused because the name is then taken
let sending = false;
document.getElementById('coworkingSpaceForm').addEventListener('submit', (event) => {
    if (sending) event.preventDefault();
    sending = true;
});
window.addEventListener('pageshow', () => { sending = false; }); // Coming back with the Back button

// The last day cannot be before the first one
const availableFrom = document.getElementById('availableFrom');
const limitLastDay = () => document.getElementById('availableUntil').min = availableFrom.value;
availableFrom.addEventListener('change', limitLastDay);
limitLastDay();

// Another room of a known facility: fill in the contact details that are still empty
const facilities = @json($facilities->keyBy('facility_name'));
document.getElementById('facilityName').addEventListener('change', function() {
    ['phone', 'email', 'location'].forEach((name) => {
        const input = document.getElementById(name);
        if (!input.value) input.value = facilities[this.value]?.[name] ?? '';
    });
});

document.querySelector('#coworkingSpaceForm .invalid-feedback')?.parentElement.scrollIntoView({ block: 'center' });
</script>