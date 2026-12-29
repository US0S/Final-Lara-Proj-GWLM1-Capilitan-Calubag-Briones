
@extends('layouts.app')

@section('title', 'Certificate Preview | Barangay Records')
@section('page-title', 'Certificate Preview')

@push('styles')
<style>
    .certificate-preview-layout {
        display: grid;
        grid-template-columns: minmax(280px, .85fr) minmax(380px, 1.15fr);
        gap: 24px;
        align-items: start;
    }

    .preview-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 24px;
        min-width: 0;
    }

    .preview-panel h3 {
        margin: 0 0 8px;
        color: #28583d;
    }

    .preview-description {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 22px;
    }

    .preview-field {
        margin-bottom: 18px;
    }

    .preview-field label {
        display: block;
        font-weight: 600;
        margin-bottom: 7px;
        color: #334155;
    }

    .preview-field input,
    .preview-field textarea {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        padding: 10px 12px;
        font: inherit;
        box-sizing: border-box;
    }

    .preview-field input:focus,
    .preview-field textarea:focus {
        outline: 2px solid #28583d;
        outline-offset: 1px;
    }

    .preview-field textarea {
        resize: vertical;
        min-height: 85px;
    }

    .preview-field input[readonly],
    .preview-field textarea[readonly] {
        background: #f8fafc;
        color: #64748b;
    }

    .document-preview {
        background: #e5e7eb;
        padding: 20px;
        border-radius: 10px;
        overflow-x: auto;
    }

    .document-paper {
        background: white;
        border: 3px double #28583d;
        padding: 35px 30px;
        min-height: 650px;
        color: #202020;
        font-family: Georgia, serif;
        box-sizing: border-box;
    }

    .document-header {
        text-align: center;
        border-bottom: 1px solid #28583d;
        padding-bottom: 15px;
    }

    .document-seal {
        width: 65px;
        height: 65px;
        border: 2px solid #28583d;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0 auto 12px;
        font-size: 9px;
        color: #28583d;
        text-align: center;
    }

    .document-header h2 {
        color: #28583d;
        font-size: 17px;
        margin: 5px 0;
    }

    .document-header p {
        margin: 4px 0;
    }

    .document-title {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        color: #28583d;
        margin: 40px 0 30px;
    }

    .document-body {
        line-height: 2;
        text-align: justify;
        min-height: 250px;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .document-body p {
        margin-bottom: 16px;
    }

    .document-signatories {
        width: 100%;
        margin-top: 65px;
        border-collapse: collapse;
    }

    .document-signatories td {
        width: 50%;
        text-align: center;
        vertical-align: top;
        padding: 8px;
    }

    .document-signatories strong {
        text-decoration: underline;
    }

    .document-footer {
        text-align: center;
        font-size: 9px;
        color: #666;
        margin-top: 40px;
    }

    .preview-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    .preview-note {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
        padding: 12px;
        border-radius: 8px;
        font-size: 13px;
        margin-bottom: 18px;
    }

    .preview-section-title {
        margin-top: 25px !important;
        padding-top: 18px;
        border-top: 1px solid #e5e7eb;
    }

    @media (max-width: 900px) {
        .certificate-preview-layout {
            grid-template-columns: 1fr;
        }
    }

    @media print {
        @page {
            margin: 15mm;
        }

        body * {
            visibility: hidden !important;
        }

        #certificate-document,
        #certificate-document * {
            visibility: visible !important;
        }

        #certificate-document {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: 3px double #28583d;
            box-shadow: none;
        }

        .document-preview {
            background: white;
            padding: 0;
        }
    }

    /* Formal live certificate preview */

    .formal-document {
        width: 100%;
        min-height: 0;
        aspect-ratio: var(--paper-ratio);
        display: flex;
        flex-direction: column;
        padding: 20px;
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 12px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .formal-draft-notice {
        border: 1px solid #a12b2b;
        background: #fff1f1;
        color: #a12b2b;
        text-align: center;
        font-size: 9px;
        font-weight: bold;
        padding: 5px;
        margin-bottom: 12px;
    }

    .formal-header {
        display: grid;
        grid-template-columns: 55px minmax(0, 1fr) 55px;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid #28583d;
        padding-bottom: 12px;
    }

    .formal-branding img {
        display: block;
        max-width: 100%;
        max-height: 65px;
        margin: auto;
        object-fit: contain;
    }

    .formal-header-text {
        text-align: center;
    }

    .formal-header-text p {
        font-size: 9px;
        margin: 3px 0;
    }

    .formal-header-text h2 {
        font-size: 16px;
        color: #28583d;
        margin: 5px 0;
    }

    .formal-document .document-title {
        font-size: 19px;
        margin: 20px 0;
    }

    .formal-document .document-body {
        min-height: 0;
        flex: 1 0 auto;
        font-size: 12px;
        line-height: 1.65;
    }

    .formal-document .document-body p {
        margin: 0 0 10px;
    }

    .formal-document .ql-align-left {
        text-align: left;
    }

    .formal-document .ql-align-center {
        text-align: center;
    }

    .formal-document .ql-align-right {
        text-align: right;
    }

    .formal-document .ql-align-justify {
        text-align: justify;
    }

    .formal-date {
        margin-top: 12px;
    }

    .formal-reference {
        font-size: 10px;
        margin-top: 8px;
    }

    .formal-validation {
        display: grid;
        grid-template-columns: 30% minmax(0, 1fr);
        align-items: center;
        gap: 15px;
        margin-top: 20px;
    }

    .formal-stamp {
        text-align: center;
        font-size: 9px;
        color: #777;
    }

    .formal-stamp-circle {
        width: 75px;
        height: 75px;
        max-width: 100%;
        border: 1px dashed #999;
        border-radius: 50%;
        margin: auto;
    }

    .formal-signature {
        text-align: center;
        margin: 22px 0 12px;
    }

    .formal-signature strong {
        display: block;
        border-top: 1px solid #333;
        padding-top: 5px;
    }

    .formal-signature p {
        font-size: 10px;
        margin: 3px 0;
    }

    .formal-footer {
        border-top: 1px solid #28583d;
        padding-top: 8px;
        margin-top: 15px;
        text-align: center;
        font-size: 9px;
        color: #555;
    }

    .formal-footer p {
        margin: 4px 0;
    }

    @media print {
        .formal-draft-notice {
            color: #a12b2b !important;
            border: 1px solid #a12b2b !important;
        }
    }

</style>
@endpush

@section('content')

<section class="request-heading">
    <div>
        <p class="request-eyebrow">Certificate Customization</p>

        <h2>{{ $certificateRequest->control_number }}</h2>

        <p class="request-subtitle">
            Review and customize the certificate before official issuance.
        </p>
    </div>

    <a href="{{ route('certificates.show', $certificateRequest) }}"
       class="request-button request-button-secondary">
        Back to Request
    </a>
</section>

@if ($errors->any())
    <div class="request-alert request-alert-error">
        <strong>Please correct the following errors:</strong>

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="preview-note">
    <strong>Draft Preview Only</strong><br>
    No official certificate has been issued.
    Changes will only be saved when you generate the official certificate.
</div>

<div class="certificate-preview-layout">

    {{-- CERTIFICATE INFORMATION AND EDITABLE FIELDS --}}
    <section class="preview-panel">

        <h3>Certificate Information</h3>

        <p class="preview-description">
            {{ $template->template_name }}
            — Version {{ $template->version }}
        </p>

        <div class="preview-field">
            <label>Resident</label>

            <input type="text"
                   value="{{ $previewData['resident_name'] ?? '' }}"
                   readonly>
        </div>

        <div class="preview-field">
            <label>Registered Address</label>

            <textarea readonly>{{ $previewData['address'] ?? '' }}</textarea>
        </div>

        <div class="preview-field">
            <label>Certificate Type</label>

            <input type="text"
                   value="{{ $template->template_name }}"
                   readonly>
        </div>

        <div class="preview-field">
            <label>Request Control Number</label>

            <input type="text"
                   value="{{ $certificateRequest->control_number }}"
                   readonly>
        </div>

        <form method="POST"
              action="{{ route('certificates.issue', $certificateRequest) }}"
              id="certificate-issue-form">

            @csrf

            <h3 class="preview-section-title">
                Editable Certificate Fields
            </h3>

            <p class="preview-description">
                These fields can be customized before issuing the certificate.
                Changes will appear in the document preview when a matching
                template placeholder exists.
            </p>

            @foreach ($editableFields as $field)

                @php
                    $fieldLabels = [
                        'purpose' => 'Purpose',
                        'additional_remarks' => 'Additional Remarks',
                        'business_name' => 'Business Name',
                        'business_address' => 'Business Address',
                        'business_nature' => 'Nature of Business',
                        'assessment_remarks' => 'Assessment Remarks',
                        'ownership_description' => 'Ownership Description',
                        'property_description' => 'Property Description',
                        'residency_duration' => 'Duration of Residency',
                        'application_details' => 'Application Details',
                        'senior_citizen_id' => 'Senior Citizen ID',
                        'number_of_dependents' => 'Number of Dependents',
                        'destination' => 'Travel Destination',
                        'travel_dates' => 'Travel Dates',
                    ];

                    $fieldLabel = $fieldLabels[$field]
                        ?? ucwords(str_replace('_', ' ', $field));

                    $defaultValue = $field === 'purpose'
                        ? ($previewData['purpose'] ?? '')
                        : '';

                    $fieldValue = old(
                        'custom_fields.'.$field,
                        $customFields[$field] ?? $defaultValue
                    );
                @endphp

                <div class="preview-field">

                    <label for="custom-{{ $field }}">
                        {{ $fieldLabel }}
                    </label>

                    @if ($field === 'number_of_dependents')

                        <input type="number"
                               min="0"
                               name="custom_fields[{{ $field }}]"
                               id="custom-{{ $field }}"
                               value="{{ $fieldValue }}"
                               data-preview-field="{{ $field }}">

                    @else

                        <textarea
                            name="custom_fields[{{ $field }}]"
                            id="custom-{{ $field }}"
                            maxlength="2000"
                            data-preview-field="{{ $field }}"
                            placeholder="Enter {{ strtolower($fieldLabel) }}">{{ $fieldValue }}</textarea>

                    @endif

                </div>

            @endforeach

            <div class="preview-actions">

                <button type="button"
                        class="request-button request-button-secondary"
                        onclick="window.print()">
                    Print Draft Preview
                </button>

                <button type="submit"
                        class="request-button request-button-primary"
                        onclick="return confirm('Are you sure you want to generate and permanently issue this official certificate?');">
                    Generate Official Certificate
                </button>

            </div>

        </form>

    </section>

    {{-- LIVE DOCUMENT PREVIEW --}}
    <section class="preview-panel">

        <h3>Document Preview</h3>

        <p class="preview-description">
            This document reflects the configured certificate template.
        </p>

        <div class="document-preview">

            @php
    $assets = app(\App\Services\CertificateAssetService::class);
    $logoUri = $assets->dataUri($template->logo_path);
    $sealUri = $assets->dataUri($template->seal_path);

    $dimensions = match (strtolower($template->paper_size ?? 'a4')) {
        'letter' => [612, 792],
        'legal' => [612, 1008],
        default => [595.28, 841.89],
    };

    if ($template->orientation === 'landscape') {
        $dimensions = array_reverse($dimensions);
    }
@endphp

<div class="document-paper formal-document"
     id="certificate-document"
     style="--paper-ratio: {{ $dimensions[0] }} / {{ $dimensions[1] }};">

    <div class="formal-draft-notice">
        DRAFT PREVIEW - NOT VALID FOR ISSUANCE
    </div>

    <div class="formal-header">
        <div class="formal-branding">
            @if($logoUri)
                <img src="{{ $logoUri }}" alt="Barangay Logo">
            @endif
        </div>

        <div class="formal-header-text">
            <p>REPUBLIC OF THE PHILIPPINES</p>

            <h2>{{ $template->barangay_name }}</h2>

            <p>{{ implode(', ', array_filter([
                $template->municipality,
                $template->province
            ])) }}</p>

            <p>OFFICE OF THE BARANGAY COUNCIL</p>
        </div>

        <div class="formal-branding">
            @if($sealUri)
                <img src="{{ $sealUri }}" alt="Printed Barangay Seal">
            @endif
        </div>
    </div>

    <div class="document-title">
        {{ $template->title }}
    </div>

    <div class="document-body">
        {!! $previewBody !!}
    </div>

    <div class="formal-date">
        Issued this {{ $previewData['issued_at'] ?? '' }}.
    </div>

    <div class="formal-reference">
        <strong>Certificate No.:</strong> Not yet issued
        <br>
        <strong>Request Control No.:</strong>
        {{ $certificateRequest->control_number }}
    </div>

    <div class="formal-validation">
        <div class="formal-stamp">
            <div class="formal-stamp-circle"></div>
            <p>Space for physical validation stamp</p>
        </div>

        <div class="formal-signatures">
            <div class="formal-signature">
                <strong>{{ $template->signatory_name ?? 'Authorized Signatory' }}</strong>
                <p>{{ $template->signatory_position ?? 'Punong Barangay' }}</p>
            </div>

            @if($template->second_signatory_name || $template->second_signatory_position)
                <div class="formal-signature">
                    <strong>{{ $template->second_signatory_name }}</strong>
                    <p>{{ $template->second_signatory_position }}</p>
                </div>
            @endif
        </div>
    </div>

    <div class="formal-footer">
        <strong>
            Not valid without authorized signature and official physical stamp.
        </strong>

        <p>
            Generated through the Barangay Bahaghari
            Records and Issuance System.
        </p>

        <p>This is a preview, not an issued certificate.</p>
    </div>

</div>
</div>
</section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const fields = document.querySelectorAll('[data-preview-field]');

    fields.forEach(function (field) {

        function updatePreview() {

            const fieldName = field.dataset.previewField;

            const value = field.value.trim();

            const placeholders = document.querySelectorAll(
                '[data-template-field]'
            );

            placeholders.forEach(function (element) {

                if (element.dataset.templateField === fieldName) {

                    element.textContent = value || '[' +
                        fieldName.replaceAll('_', ' ') + ']';

                }

            });

        }

        field.addEventListener('input', updatePreview);

        // Ensure values restored after validation errors
        // are reflected in the preview immediately.
        updatePreview();

    });

});
</script>

@endsection
