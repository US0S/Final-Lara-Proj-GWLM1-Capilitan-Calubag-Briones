
@extends('layouts.app')

@section('title', 'Certificate Template Version Details')
@section('page-title', 'Template Version Details')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-template-editor.css') }}">
@endpush

@section('content')

@php
    $assets = app(\App\Services\CertificateAssetService::class);
@endphp

<div class="template-editor">

    <div class="editor-heading">
        <div>
            <span class="editor-eyebrow">CERTIFICATE MANAGEMENT</span>
            <h1>{{ $certificateType->name }}</h1>
            <p>Published Template Version {{ $templateVersion->version }}</p>
        </div>

        <div class="editor-actions">

            <a href="{{ route('certificate-templates.preview-version', [
                'certificate_type' => $certificateType,
                'version' => $templateVersion->version
            ]) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="editor-button editor-button-primary">
                Preview PDF
            </a>

            <a href="{{ route('certificate-templates.history', $certificateType) }}"
               class="editor-button editor-button-secondary">
                Back to History
            </a>
        </div>
    </div>

    <div class="editor-alert editor-alert-info">
        <strong>Read-only published version</strong>
        <p>This historical record cannot be edited or deleted.
            Changes must be made through a new draft.</p>
    </div>

    <div class="editor-status-grid">

        <div class="editor-status-card">
            <span>Certificate Code</span>
            <strong>{{ $certificateType->code }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Version</span>
            <strong>V{{ $templateVersion->version }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Published By</span>
            <strong>{{ $templateVersion->publisher?->name ?? 'Not recorded' }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Published Date</span>
            <strong>{{ $templateVersion->published_at?->copy()->timezone('Asia/Manila')->format('M d, Y') ?? 'Not recorded' }}</strong>
        </div>

    </div>

    <section class="editor-section">
        <h2>1. Publication Summary</h2>

        <p>{{ $templateVersion->change_summary ?? 'No change summary recorded.' }}</p>
    </section>

    <section class="editor-section">
        <h2>2. Template Information</h2>

        <div class="editor-form-grid">

            @foreach([
                'template_name' => 'Template Name',
                'title' => 'Certificate Title',
                'barangay_name' => 'Barangay Name',
                'municipality' => 'Municipality',
                'province' => 'Province',
                'paper_size' => 'Paper Size',
                'orientation' => 'Orientation'
            ] as $field => $label)

                <div class="editor-field">
                    <label>{{ $label }}</label>

                    <input type="text"
                           readonly
                           value="{{ $templateData[$field] ?? 'Not configured' }}">
                </div>

            @endforeach

        </div>
    </section>

    <section class="editor-section">
        <h2>3. Historical Logo and Printed Seal</h2>

        <div class="editor-form-grid">

            @foreach([
                'logo_path' => 'Barangay Logo',
                'seal_path' => 'Printed Barangay Seal'
            ] as $field => $label)

                @php
                    $uri = $assets->dataUri($templateData[$field] ?? null);
                @endphp

                <div class="editor-asset-card">
                    <strong>{{ $label }}</strong>

                    <div class="editor-asset-preview">
                        @if($uri)
                            <img src="{{ $uri }}" alt="{{ $label }}">
                        @else
                            <span>No image available for this version</span>
                        @endif
                    </div>
                </div>

            @endforeach

        </div>
    </section>

    <section class="editor-section">
        <h2>4. Certificate Content</h2>

        <p>Original saved wording and dynamic placeholders.</p>

        <div style="padding:24px;
                    border:1px solid #d1d5db;
                    background:#f8faf9;
                    line-height:1.8;
                    white-space:pre-wrap;
                    overflow-wrap:anywhere;">{{ $templateData['body_template'] ?? '' }}</div>

    </section>

    <section class="editor-section">
        <h2>5. Custom Editable Fields</h2>

        @forelse($templateData['editable_fields'] ?? [] as $field)

            <div style="padding:10px 14px;
                        margin-bottom:8px;
                        background:#f0f7f2;
                        border:1px solid #d1e2d7;
                        color:#04391a;">
                {{ ucwords(str_replace('_', ' ', $field)) }}
            </div>

        @empty

            <p>No custom editable fields configured.</p>

        @endforelse
    </section>

    <section class="editor-section">
        <h2>6. Historical Signatories</h2>

        <div class="editor-form-grid">

            @foreach([
                'signatory_name' => 'Primary Signatory',
                'signatory_position' => 'Primary Position',
                'second_signatory_name' => 'Second Signatory',
                'second_signatory_position' => 'Second Position'
            ] as $field => $label)

                <div class="editor-field">
                    <label>{{ $label }}</label>

                    <input type="text"
                           readonly
                           value="{{ $templateData[$field] ?? 'Not configured' }}">
                </div>

            @endforeach

        </div>
    </section>


    <section class="editor-section">
        <h2>7. Duplicate Template</h2>

        <p>
            Reuse this published version as a new draft
            for another certificate type.
            The original version will remain unchanged.
        </p>

        @if($errors->any())
            <div class="editor-alert editor-alert-danger">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if($destinationTypes->isEmpty())
            <div class="editor-alert editor-alert-info">
                No eligible destination certificate types are available.
            </div>
        @else
            <form method="POST"
                  action="{{ route('certificate-templates.duplicate-version', [
                      'certificate_type' => $certificateType,
                      'version' => $templateVersion->version
                  ]) }}"
                  onsubmit="return confirm('Create a new draft using this template?');">

                @csrf

                <div class="editor-field">
                    <label for="destination_id">
                        Destination Certificate Type
                    </label>

                    <select id="destination_id"
                            name="destination_id"
                            required>
                        <option value="">
                            Select certificate type
                        </option>

                        @foreach($destinationTypes as $destination)
                            <option value="{{ $destination->id }}"
                                @selected(old('destination_id') == $destination->id)>
                                {{ $destination->name }}
                                ({{ $destination->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="editor-alert editor-alert-info"
                     style="margin-top:16px;">
                    <strong>Draft only</strong>
                    <p>
                        Review the copied wording and custom fields
                        before publishing. Existing published templates
                        and issued certificates will not be changed.
                    </p>
                </div>

                <button type="submit"
                        class="editor-button editor-button-primary"
                        style="margin-top:16px;">
                    Duplicate as Draft
                </button>

            </form>
        @endif
    </section>

</div>

@endsection
