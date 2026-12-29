
@extends('layouts.app')

@section('title', 'Certificate Template Editor')
@section('page-title', 'Certificate Template Editor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/quill/quill.snow.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-template-editor.css') }}">
@endpush

@section('content')

@php
    $hasOldInput = session()->hasOldInput('base_version');

    $formRevision = $hasOldInput
        ? old('revision_token')
        : $revisionToken;

    $formBaseVersion = $hasOldInput
        ? old('base_version')
        : $baseVersion;

    $hasConflict = $hasOldInput && (
        (string) $formRevision !== (string) $revisionToken
        || (string) $formBaseVersion !== (string) $baseVersion
    );

    $blocked = $isStaleDraft || $hasConflict;

    $customFields = old(
        'editable_fields',
        $templateData['editable_fields'] ?? []
    );

    $customFields = is_array($customFields) ? $customFields : [];
@endphp

<div class="template-editor">

    <div class="editor-heading">
        <div>
            <span class="editor-eyebrow">CERTIFICATE MANAGEMENT</span>
            <h1>{{ $certificateType->name }}</h1>
            <p>Configure the layout and content of this certificate.</p>
        </div>

        <div class="editor-actions">
            <a href="{{ route('certificate-templates.index') }}"
               class="editor-button editor-button-secondary">
                Back to Templates
            </a>

            @if($published)
                <a href="{{ route('certificate-templates.history', $certificateType) }}"
                   class="editor-button editor-button-secondary">
                    Version History
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="editor-alert editor-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="editor-alert editor-alert-error">
            <strong>Please review the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="editor-status-grid">
        <div class="editor-status-card">
            <span>Certificate Code</span>
            <strong>{{ $certificateType->code }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Published Version</span>
            <strong>
                {{ $published ? 'V'.$published->version : 'Not published' }}
            </strong>
        </div>

        <div class="editor-status-card">
            <span>Draft Status</span>
            <strong>{{ $draft ? 'Saved Draft' : 'No Draft' }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Certificate Type</span>
            <strong>{{ $certificateType->is_active ? 'Active' : 'Inactive' }}</strong>
        </div>
    </div>

    <div class="editor-alert editor-alert-info">
        Saving a draft does not change the published certificate.
        Publishing creates a new version and preserves previous records.
    </div>

    @if($blocked)
        <div class="editor-alert editor-alert-error">
            This editor contains outdated information.
            Reload the editor before making further changes.

            <a href="{{ route('certificate-templates.edit', $certificateType) }}">
                Reload Editor
            </a>
        </div>
    @endif

    @if($draft && !$blocked)
    <div class="editor-preview-bar">
        <div>
            <strong>Certificate PDF Preview</strong>
            <p>Review your saved draft before publishing.</p>
        </div>

        <a id="preview-template-button"
           href="{{ route('certificate-templates.preview', $certificateType) }}"
           target="_blank"
           rel="noopener noreferrer">
            Preview PDF
        </a>
    </div>
@endif

<form id="certificate-template-form" enctype="multipart/form-data"
          method="POST"
          action="{{ route('certificate-templates.save-draft', $certificateType) }}">

        @csrf
        @method('PUT')

        <input type="hidden"
               name="base_version"
               value="{{ $formBaseVersion }}">

        <input type="hidden"
               name="revision_token"
               value="{{ $formRevision }}">

        <fieldset @disabled($blocked) class="editor-fieldset">

            <section class="editor-section">
                <h2>1. Template Information</h2>
                <p>Set the certificate name and document heading.</p>

                <div class="editor-form-grid">
                    <div class="editor-field">
                        <label for="template_name">Template Name *</label>
                        <input id="template_name"
                               name="template_name"
                               maxlength="150"
                               required
                               value="{{ old('template_name', $templateData['template_name']) }}">
                    </div>

                    <div class="editor-field">
                        <label for="title">Certificate Title *</label>
                        <input id="title"
                               name="title"
                               maxlength="255"
                               required
                               value="{{ old('title', $templateData['title']) }}">
                    </div>
                </div>
            </section>

            <section class="editor-section">
                <h2>2. Barangay Information</h2>

                <div class="editor-form-grid">
                    @foreach([
                        'barangay_name' => 'Barangay Name',
                        'municipality' => 'City / Municipality',
                        'province' => 'Province'
                    ] as $field => $label)

                        <div class="editor-field">
                            <label for="{{ $field }}">{{ $label }}</label>

                            <input id="{{ $field }}"
                                   name="{{ $field }}"
                                   maxlength="150"
                                   @required($field === 'barangay_name')
                                   value="{{ old($field, $templateData[$field] ?? '') }}">
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="editor-section">
                <h2>3. Logo and Printed Barangay Seal</h2>

                <p>Upload branding images. The printed seal does not replace the physical validation stamp or authorized signature.</p>

                <div class="editor-form-grid">
                    @foreach(['logo' => 'Barangay Logo', 'seal' => 'Printed Barangay Seal'] as $asset => $label)
                        @php
                            $imageUri = app(\App\Services\CertificateAssetService::class)
                                ->dataUri($templateData[$asset.'_path'] ?? null);
                        @endphp

                        <div class="editor-asset-card">
                            <label>{{ $label }}</label>

                            <div class="editor-asset-preview">
                                <img id="{{ $asset }}-preview"
                                     src="{{ $imageUri ?? '' }}"
                                     alt="{{ $label }}"
                                     @if(!$imageUri) hidden @endif>

                                <span id="{{ $asset }}-empty"
                                      @if($imageUri) hidden @endif>
                                    No image selected
                                </span>
                            </div>

                            <input type="file"
                                   id="{{ $asset }}_image"
                                   name="{{ $asset }}_image"
                                   accept="image/png,image/jpeg">

                            <label class="editor-asset-remove">
                                <input type="checkbox"
                                       name="remove_{{ $asset }}"
                                       id="remove_{{ $asset }}"
                                       value="1">
                                Remove saved image
                            </label>

                            <small>JPG or PNG. Maximum 2 MB.</small>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="editor-section">
                <h2>4. Document Settings</h2>

                <div class="editor-form-grid">
                    <div class="editor-field">
                        <label for="paper_size">Paper Size</label>

                        <select id="paper_size" name="paper_size">
                            @foreach([
                                'A4' => 'A4',
                                'letter' => 'Letter',
                                'legal' => 'Legal'
                            ] as $value => $label)

                                <option value="{{ $value }}"
                                    @selected(old('paper_size', $templateData['paper_size']) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="editor-field">
                        <label for="orientation">Orientation</label>

                        <select id="orientation" name="orientation">
                            @foreach(['portrait', 'landscape'] as $value)
                                <option value="{{ $value }}"
                                    @selected(old('orientation', $templateData['orientation']) === $value)>
                                    {{ ucfirst($value) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="editor-section">
                <h2>5. Certificate Content</h2>

                <p>
                    Configure the certificate wording and insert dynamic
                    information using placeholders.
                </p>

                <div class="editor-workspace">

                    <div class="editor-content-panel">
                        <label for="body_template">Certificate Body *</label>

                        <div id="quill-editor" hidden></div>

                        <textarea id="body_template"
                                  name="body_template"
                                  rows="18"
                                  maxlength="100000"
                                  required>{{ old('body_template', $templateData['body_template']) }}</textarea>

                        <small>
                            Use the formatting toolbar and automatic fields to customize your certificate.
                        </small>
                    </div>

                    <aside class="editor-placeholder-panel">
                        <h3>Automatic Fields</h3>

                        <p>Automatically populated during issuance.</p>

                        <div class="editor-placeholder-list">
                            @foreach($automaticFields as $field)
                                <button type="button"
                                        class="editor-placeholder"
                                        data-placeholder="{{ $field }}">
                                    {{ ucwords(str_replace('_', ' ', $field)) }}
                                </button>
                            @endforeach

                            <button type="button"
                                    class="editor-placeholder"
                                    data-placeholder="purpose">
                                Request Purpose
                            </button>
                        </div>
                    </aside>

                </div>
            </section>

            <section class="editor-section">
                <h2>6. Custom Editable Fields</h2>

                <p>
                    These fields can be completed by authorized personnel
                    when preparing a certificate.
                </p>

                <div id="custom-fields-list">
                    @foreach($customFields as $field)
                        @if(is_string($field))
                            <div class="editor-custom-field">
                                <input type="text"
                                       name="editable_fields[]"
                                       maxlength="64"
                                       pattern="[a-z][a-z0-9_]*"
                                       required
                                       value="{{ $field }}">

                                <button type="button"
                                        class="editor-insert-custom">
                                    Insert
                                </button>

                                <button type="button"
                                        class="editor-remove-field">
                                    Remove
                                </button>
                            </div>
                        @endif
                    @endforeach
                </div>

                <button type="button"
                        id="add-custom-field"
                        class="editor-button editor-button-secondary">
                    + Add Custom Field
                </button>

                <small>
                    Use lowercase letters, numbers and underscores.
                    Maximum of 30 fields.
                </small>
            </section>

            <section class="editor-section">
                <h2>7. Signatories</h2>

                <div class="editor-form-grid">
                    @foreach([
                        'signatory_name' => 'Primary Signatory Name',
                        'signatory_position' => 'Primary Position',
                        'second_signatory_name' => 'Second Signatory Name',
                        'second_signatory_position' => 'Second Position'
                    ] as $field => $label)

                        <div class="editor-field">
                            <label for="{{ $field }}">{{ $label }}</label>

                            <input id="{{ $field }}"
                                   name="{{ $field }}"
                                   maxlength="150"
                                   value="{{ old($field, $templateData[$field] ?? '') }}">
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="editor-save-bar">
                <span id="editor-change-status">No unsaved changes</span>

                <button type="submit"
                        class="editor-button editor-button-primary">
                    Save Draft
                </button>
            </div>

        </fieldset>
    </form>

    @if($draft)
        <section class="editor-section editor-publication-section">
            <h2>8. Draft Publication</h2>

            <p>
                Only saved draft content will be published.
                Save your changes before publishing.
            </p>

            <form id="publish-template-form"
                  method="POST"
                  action="{{ route('certificate-templates.publish', $certificateType) }}">

                @csrf

                <input type="hidden"
                       name="revision_token"
                       value="{{ $revisionToken }}">

                <input type="hidden"
                       name="draft_hash"
                       value="{{ $draftHash }}">

                <div class="editor-field">
                    <label for="change_summary">Change Summary</label>

                    <textarea id="change_summary"
                              name="change_summary"
                              rows="3"
                              maxlength="1000"
                              placeholder="Describe the changes made..."></textarea>
                </div>

                <button type="submit"
                        id="publish-template-button"
                        class="editor-button editor-button-primary"
                        @disabled($blocked)>
                    Publish Template
                </button>
            </form>

            <hr>

            <form id="discard-template-form"
                  method="POST"
                  action="{{ route('certificate-templates.discard-draft', $certificateType) }}">

                @csrf
                @method('DELETE')

                <input type="hidden"
                       name="revision_token"
                       value="{{ $revisionToken }}">

                <button type="submit"
                        class="editor-button editor-button-danger"
                        @disabled($hasConflict)>
                    Discard Saved Draft
                </button>
            </form>
        </section>
    @endif

</div>

@endsection

@push('scripts')
    <script src="{{ asset('vendor/quill/quill.js') }}" defer></script>
    <script src="{{ asset('js/certificate-template-editor.js') }}" defer></script>
@endpush
