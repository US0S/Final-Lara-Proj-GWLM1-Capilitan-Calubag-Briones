<div class="resident-form-section">
    <h3>Personal details</h3>
    <div class="resident-form-grid">
        <label>
            <span>First name <b>*</b></span>
            <input name="first_name" value="{{ old('first_name', $resident->first_name) }}" autocomplete="given-name" pattern="[\p{L}\p{M} .'-]+" title="Use letters, spaces, apostrophes, or hyphens." required>
            @error('first_name') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Middle name</span>
            <input name="middle_name" value="{{ old('middle_name', $resident->middle_name) }}" autocomplete="additional-name" pattern="[\p{L}\p{M} .'-]*" title="Use letters, spaces, apostrophes, or hyphens.">
            @error('middle_name') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Last name <b>*</b></span>
            <input name="last_name" value="{{ old('last_name', $resident->last_name) }}" autocomplete="family-name" pattern="[\p{L}\p{M} .'-]+" title="Use letters, spaces, apostrophes, or hyphens." required>
            @error('last_name') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Suffix</span>
            <input name="suffix" value="{{ old('suffix', $resident->suffix) }}" placeholder="Jr., Sr., III">
            @error('suffix') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Gender <b>*</b></span>
            <select name="sex" required>
                <option value="">Select</option>
                @foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('sex', $resident->sex) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('sex') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Birth date <b>*</b></span>
            <input type="date" name="birth_date" value="{{ old('birth_date', $resident->birth_date?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" required>
            @error('birth_date') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Birthplace</span>
            <input name="birthplace" value="{{ old('birthplace', $resident->birthplace) }}" placeholder="Municipality, Province">
            @error('birthplace') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Civil status <b>*</b></span>
            <select name="civil_status" required>
                @foreach (['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'divorced' => 'Divorced', 'separated' => 'Separated'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('civil_status', $resident->civil_status ?? 'single') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('civil_status') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
    </div>
</div>

<div class="resident-form-section">
    <h3>Household and community</h3>
    <div class="resident-form-grid">
        <label class="resident-field-wide">
            <span>Household <b>*</b></span>
            <select name="household_id" required>
                <option value="">Select a household</option>
                @foreach ($households as $household)
                    <option value="{{ $household->id }}" @selected((string) old('household_id', $resident->household_id) === (string) $household->id)>
                        {{ $household->household_code }} — {{ $household->purok?->name }} — {{ $household->house_number }} {{ $household->street }}
                    </option>
                @endforeach
            </select>
            @error('household_id') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Citizenship <b>*</b></span>
            <input name="citizenship" value="{{ old('citizenship', $resident->citizenship ?? 'Filipino') }}" required>
            @error('citizenship') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Religion</span>
            <input name="religion" value="{{ old('religion', $resident->religion) }}">
            @error('religion') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Educational attainment</span>
            <select name="educational_attainment">
                <option value="">Not specified</option>
                @foreach (['No formal education', 'Elementary', 'High School', 'Senior High School', 'Vocational', 'College', 'Postgraduate'] as $education)
                    <option value="{{ $education }}" @selected(old('educational_attainment', $resident->educational_attainment) === $education)>{{ $education }}</option>
                @endforeach
            </select>
            @error('educational_attainment') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Occupation</span>
            <input name="occupation" value="{{ old('occupation', $resident->occupation) }}">
            @error('occupation') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Sector</span>
            <input name="sector" value="{{ old('sector', $resident->sector) }}" placeholder="Senior citizen, PWD, etc.">
            @error('sector') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Registered voter <b>*</b></span>
            <select name="is_registered_voter" required>
                <option value="0" @selected((string) old('is_registered_voter', (int) $resident->is_registered_voter) === '0')>No</option>
                <option value="1" @selected((string) old('is_registered_voter', (int) $resident->is_registered_voter) === '1')>Yes</option>
            </select>
            @error('is_registered_voter') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Residency status <b>*</b></span>
            <select name="residency_status" required>
                @foreach (['active' => 'Active', 'transferred' => 'Transferred', 'deceased' => 'Deceased'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('residency_status', $resident->residency_status ?? 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('residency_status') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
        <label>
            <span>Profile status <b>*</b></span>
            <select name="profile_status" required>
                @foreach (['active' => 'Complete', 'incomplete' => 'Incomplete', 'under_review' => 'Under review'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('profile_status', $resident->profile_status ?? 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('profile_status') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
    </div>
</div>

<div class="resident-form-section">
    <h3>Resident photo</h3>
    <div class="resident-photo-control">
        <img id="resident-photo-preview"
             src="{{ $resident->photo_path ? asset('storage/'.$resident->photo_path) : asset('images/resident-placeholder.svg') }}"
             alt="Resident photo preview">
        <label>
            <span>Upload photo (JPG, PNG, or WebP; maximum 2 MB)</span>
            <input id="resident-photo-input" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            @error('photo') <small class="resident-field-error">{{ $message }}</small> @enderror
        </label>
    </div>
</div>
