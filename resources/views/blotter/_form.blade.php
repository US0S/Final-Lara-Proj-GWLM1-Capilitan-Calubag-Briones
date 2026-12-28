
@csrf

@if ($errors->any())
    <div class="blotter-alert blotter-alert-error" role="alert">
        <strong>Please correct the following errors:</strong>

        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<section class="blotter-form-section">

    <h3>Involved Parties</h3>

    <div class="blotter-form-grid">

        @foreach ([
            'complainant_id' => 'Complainant',
            'respondent_id' => 'Respondent'
        ] as $field => $label)

            <div class="blotter-resident-picker"
                 data-resident-picker>

                <label for="{{ $field }}-search">
                    <span>Search {{ $label }}</span>
                </label>

                <input type="search"
                       id="{{ $field }}-search"
                       data-resident-search
                       placeholder="Search name, code, household or Purok"
                       autocomplete="off">

                <label for="{{ $field }}">
                    <span>{{ $label }} *</span>
                </label>

                <select name="{{ $field }}"
                        id="{{ $field }}"
                        data-resident-select
                        required>

                    <option value="">
                        Select {{ strtolower($label) }}
                    </option>

                    @foreach ($residents as $resident)

                        @php
                            $fullName = trim(implode(' ', array_filter([
                                $resident->first_name,
                                $resident->middle_name,
                                $resident->last_name,
                                $resident->suffix,
                            ])));

                            $householdCode = $resident->household?->household_code
                                ?? 'No household';

                            $purokName = $resident->household?->purok?->name
                                ?? 'No Purok';
                        @endphp

                        <option value="{{ $resident->id }}"
                                data-search="{{ $fullName }} {{ $resident->resident_code }} {{ $householdCode }} {{ $purokName }}"
                                data-name="{{ $fullName }}"
                                data-code="{{ $resident->resident_code }}"
                                data-household="{{ $householdCode }}"
                                data-purok="{{ $purokName }}"
                                @selected(old($field, $blotterRecord->{$field}) == $resident->id)>

                            {{ $fullName }}
                            — {{ $resident->resident_code }}
                            — {{ $householdCode }}
                            — {{ $purokName }}

                        </option>

                    @endforeach

                </select>

                <small class="blotter-field-help"
                       data-resident-count
                       aria-live="polite">
                    {{ $residents->count() }} residents available
                </small>

                <div class="blotter-resident-summary"
                     data-resident-summary
                     hidden>

                    <strong data-summary-name></strong>

                    <span data-summary-code></span>

                    <span data-summary-address></span>

                </div>

                @error($field)
                    <span class="blotter-field-error">
                        {{ $message }}
                    </span>
                @enderror

            </div>

        @endforeach

    </div>

</section>

<section class="blotter-form-section">

    <h3>Incident Information</h3>

    <div class="blotter-form-grid">

        <label>
            <span>Incident Date *</span>

            <input type="date"
                   name="incident_date"
                   max="{{ now()->toDateString() }}"
                   value="{{ old('incident_date', $blotterRecord->incident_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                   required>

            @error('incident_date')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror
        </label>

        <label>
            <span>Incident Time</span>

            <input type="time"
                   name="incident_time"
                   value="{{ old('incident_time', $blotterRecord->incident_time ? substr($blotterRecord->incident_time, 0, 5) : '') }}">

            @error('incident_time')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="blotter-field-wide">
            <span>Incident Location *</span>

            <input type="text"
                   name="location"
                   maxlength="255"
                   value="{{ old('location', $blotterRecord->location) }}"
                   placeholder="Enter the location of the incident"
                   required>

            @error('location')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="blotter-field-wide">
            <span>Incident Description *</span>

            <textarea name="incident_description"
                      rows="6"
                      maxlength="10000"
                      placeholder="Describe the reported incident in detail."
                      required>{{ old('incident_description', $blotterRecord->incident_description) }}</textarea>

            @error('incident_description')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror
        </label>

    </div>

</section>

<section class="blotter-form-section">

    <h3>Case Status and Action Taken</h3>

    <div class="blotter-form-grid">

        <label>
            <span>Case Status *</span>

            <select name="status"
                    id="blotter-case-status"
                    required>

                @foreach ($statuses as $value => $label)

                    <option value="{{ $value }}"
                        @selected(old('status', $blotterRecord->status ?? 'open') === $value)>
                        {{ $label }}
                    </option>

                @endforeach

            </select>

            @error('status')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror

            @unless ($blotterRecord->exists)
                <small class="blotter-field-help">
                    All newly registered cases begin with Open status.
                </small>
            @endunless
        </label>

        <label class="blotter-field-wide">
            <span>Action Taken</span>

            <textarea name="action_taken"
                      id="blotter-action-taken"
                      rows="5"
                      maxlength="10000"
                      placeholder="Describe any action, mediation, settlement, or referral.">{{ old('action_taken', $blotterRecord->action_taken) }}</textarea>

            <small class="blotter-field-help">
                Required for ongoing, settled, and referred cases.
            </small>

            @error('action_taken')
                <span class="blotter-field-error">{{ $message }}</span>
            @enderror
        </label>

    </div>

</section>

<div class="blotter-form-actions">

    <a href="{{ $blotterRecord->exists
        ? route('blotter.show', $blotterRecord)
        : route('blotter.index') }}"
       class="blotter-button blotter-button-secondary">
        Cancel
    </a>

    <button type="submit"
            class="blotter-button blotter-button-primary">

        {{ $blotterRecord->exists
            ? 'Save Changes'
            : 'Register Blotter Record' }}

    </button>

</div>
