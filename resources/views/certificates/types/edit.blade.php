
@extends('layouts.app')

@section('title', 'Edit Certificate Type | Barangay Records')
@section('page-title', 'Edit Certificate Type')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
@endpush

@section('content')

    <section class="certificate-heading">
        <div>
            <p class="certificate-eyebrow">Barangay Services</p>
            <h2>Edit Certificate Type</h2>
            <p class="certificate-subtitle">
                Update the information, fee, and availability of this certificate.
            </p>
        </div>

        <a href="{{ route('certificate-types.index') }}"
           class="certificate-button certificate-button-secondary">
            Back to Certificate Types
        </a>
    </section>

    @if ($errors->any())
        <div class="certificate-alert certificate-alert-error">
            Please correct the errors below.
        </div>
    @endif

    <form method="POST"
          action="{{ route('certificate-types.update', $certificateType) }}"
          class="certificate-form">

        @csrf
        @method('PUT')

        <div class="certificate-form-section">
            <h3>Certificate Information</h3>

            <div class="certificate-form-grid">

                <label>
                    Certificate Code
                    <input
                        type="text"
                        name="code"
                        value="{{ old('code', $certificateType->code) }}"
                        maxlength="30"
                        required>
                    @error('code')
                        <span class="certificate-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Certificate Name
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $certificateType->name) }}"
                        maxlength="255"
                        required>
                    @error('name')
                        <span class="certificate-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="certificate-field-wide">
                    Description
                    <textarea
                        name="description"
                        rows="4"
                        maxlength="2000"
                        placeholder="Describe the purpose of this certificate">{{ old('description', $certificateType->description) }}</textarea>
                    @error('description')
                        <span class="certificate-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Certificate Fee (PHP)
                    <input
                        type="number"
                        name="fee"
                        value="{{ old('fee', $certificateType->fee) }}"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        required>
                    @error('fee')
                        <span class="certificate-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="certificate-checkbox-field">
                    <input
                        type="hidden"
                        name="is_active"
                        value="0">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked((string) old('is_active', (int) $certificateType->is_active) === '1')>

                    <span>Active certificate type</span>
                </label>

            </div>
        </div>

        <div class="certificate-form-actions">
            <a href="{{ route('certificate-types.index') }}"
               class="certificate-button certificate-button-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="certificate-button certificate-button-primary">
                Update Certificate Type
            </button>
        </div>

    </form>

@endsection
