
@extends('layouts.app')

@section('title', 'New Certificate Request | Barangay Records')
@section('page-title', 'New Certificate Request')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-requests.css') }}">
@endpush

@section('content')

    <section class="request-heading">
        <div>
            <p class="request-eyebrow">Barangay Services</p>
            <h2>Register Certificate Request</h2>
            <p class="request-subtitle">
                Provide the resident and certificate information.
            </p>
        </div>

        <a href="{{ route('certificates.index') }}"
           class="request-button request-button-secondary">
            Back to Requests
        </a>
    </section>

    @if ($errors->any())
        <div class="request-alert request-alert-error">
            Please correct the errors below before submitting.
        </div>
    @endif

    <form method="POST"
          action="{{ route('certificates.store') }}"
          class="request-form">

        @csrf

        <div class="request-form-section">
            <h3>Application Information</h3>

            <div class="request-form-grid">

                <label class="request-field-wide">
                    Resident

                    <select name="resident_id" required>
                        <option value="">Select Resident</option>

                        @foreach ($residents as $resident)
                            <option
                                value="{{ $resident->id }}"
                                @selected(old('resident_id') == $resident->id)>

                                {{ $resident->last_name }},
                                {{ $resident->first_name }}
                                {{ $resident->middle_name }}
                                {{ $resident->suffix }}

                                ({{ $resident->resident_code }})
                            </option>
                        @endforeach
                    </select>

                    @error('resident_id')
                        <span class="request-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </label>

                <label class="request-field-wide">
                    Certificate Type

                    <select
                        name="certificate_type_id"
                        id="certificate_type_id"
                        required>

                        <option value="">Select Certificate Type</option>

                        @foreach ($certificateTypes as $type)
                            <option
                                value="{{ $type->id }}"
                                data-fee="{{ number_format((float) $type->fee, 2, '.', '') }}"
                                @selected(old('certificate_type_id') == $type->id)>

                                {{ $type->name }}
                                — ₱{{ number_format((float) $type->fee, 2) }}
                            </option>
                        @endforeach
                    </select>

                    @error('certificate_type_id')
                        <span class="request-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </label>

                <div class="request-fee-display request-field-wide">
                    <span>Certificate Fee</span>

                    <strong id="selected-certificate-fee">
                        ₱0.00
                    </strong>

                    <small>
                        Displayed for reference only.
                    </small>
                </div>

                <label class="request-field-wide">
                    Purpose of Request

                    <textarea
                        name="purpose"
                        rows="5"
                        maxlength="2000"
                        placeholder="Explain why the resident needs this certificate."
                        required>{{ old('purpose') }}</textarea>

                    @error('purpose')
                        <span class="request-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </label>

            </div>
        </div>

        <div class="request-form-section">
            <h3>Request Information</h3>

            <p class="request-help">
                The system will automatically generate a control number,
                record the request date, and assign Pending status.
            </p>
        </div>

        <div class="request-form-actions">

            <a href="{{ route('certificates.index') }}"
               class="request-button request-button-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="request-button request-button-primary">
                Submit Certificate Request
            </button>

        </div>

    </form>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('certificate_type_id');
    const display = document.getElementById('selected-certificate-fee');

    function updateFee() {
        const selected = select.options[select.selectedIndex];
        const fee = Number(selected?.dataset.fee ?? 0);

        display.textContent = '₱' + fee.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    select.addEventListener('change', updateFee);
    updateFee();
});
</script>
@endpush
