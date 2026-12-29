
@extends('layouts.app')

@section('title', 'Certificate Templates | Barangay Records')
@section('page-title', 'Certificate Templates')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-templates.css') }}">
@endpush

@section('content')

<div class="template-management">

    {{-- Alerts --}}
    @if (session('success'))
        <div class="certificate-alert certificate-alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="certificate-alert certificate-alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="certificate-alert certificate-alert-error" role="alert">
            <strong>Please review the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Page Heading --}}
    <section class="certificate-heading">
        <div>
            <p class="certificate-eyebrow">Barangay Services</p>
            <h2>Certificate Templates</h2>
            <p class="certificate-subtitle">
                Manage certificate designs, unpublished drafts,
                and published versions.
            </p>
        </div>

        <div class="template-heading-actions">
            <a href="{{ route('certificate-types.index') }}"
               class="certificate-button certificate-button-secondary">
                Certificate Types
            </a>

            <a href="{{ route('certificate-types.create') }}"
               class="certificate-button certificate-button-primary">
                + Add Certificate Type
            </a>
        </div>
    </section>

    {{-- Statistics --}}
    <section class="template-statistics"
             aria-label="Template statistics">

        <article class="template-stat-card">
            <p>Total Certificate Types</p>
            <strong>
                {{ number_format($statistics['total_types']) }}
            </strong>
            <small>Registered certificate types</small>
        </article>

        <article class="template-stat-card template-stat-published">
            <p>Published Templates</p>
            <strong>
                {{ number_format($statistics['published']) }}
            </strong>
            <small>Types with a published version</small>
        </article>

        <article class="template-stat-card template-stat-draft">
            <p>Unpublished Drafts</p>
            <strong>
                {{ number_format($statistics['drafts']) }}
            </strong>
            <small>Templates with saved changes</small>
        </article>

        <article class="template-stat-card template-stat-unconfigured">
            <p>Unconfigured Types</p>
            <strong>
                {{ number_format($statistics['unconfigured']) }}
            </strong>
            <small>No published template or draft</small>
        </article>

    </section>

    {{-- Information --}}
    <div class="template-information">
        <strong>Template version management</strong>
        <p>
            Saving a draft does not change the currently published
            certificate. Publishing creates a new version while
            preserving previous versions and issued certificate records.
        </p>
        <p>
            Published templates and unpublished drafts may overlap
            when an existing template is being edited.
        </p>
    </div>

    {{-- Search and Filters --}}
    <form method="GET"
          action="{{ route('certificate-templates.index') }}"
          class="certificate-filters">

        <label class="certificate-search">
            <span>Search certificate template</span>

            <input
                type="search"
                name="search"
                maxlength="150"
                value="{{ $search }}"
                placeholder="Search by code or certificate name">
        </label>

        <label>
            <span>Template Status</span>

            <select name="status">
                <option value="">All statuses</option>

                <option value="published"
                    @selected($status === 'published')>
                    Published
                </option>

                <option value="draft"
                    @selected($status === 'draft')>
                    Has Unpublished Draft
                </option>

                <option value="unconfigured"
                    @selected($status === 'unconfigured')>
                    Unconfigured
                </option>
            </select>
        </label>

        <div class="certificate-filter-actions">
            <button type="submit"
                    class="certificate-button certificate-button-secondary">
                Apply Filters
            </button>

            <a href="{{ route('certificate-templates.index') }}"
               class="certificate-clear">
                Clear
            </a>
        </div>
    </form>

    {{-- Template Registry --}}
    <section class="certificate-ledger">

        <div class="certificate-ledger-header">
            <div>
                <h3>Certificate Template Registry</h3>
                <p>
                    Configure certificate designs and review
                    their publication status.
                </p>
            </div>

            <span>
                {{ number_format($certificateTypes->total()) }} records
            </span>
        </div>

        <div class="certificate-table-scroll">

            <table class="certificate-table template-table">
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Certificate Type</th>
                        <th scope="col">Published Version</th>
                        <th scope="col">Template Status</th>
                        <th scope="col">Type Status</th>
                        <th scope="col">Versions</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($certificateTypes as $certificateType)

                        @php
                            $published = $certificateType->templateSetting;
                            $draft = $certificateType->templateDraft;
                        @endphp

                        <tr>
                            <td>
                                <strong>{{ $certificateType->code }}</strong>
                            </td>

                            <td>
                                <strong>{{ $certificateType->name }}</strong>

                                @if ($published)
                                    <small class="template-secondary-text">
                                        {{ $published->template_name }}
                                    </small>
                                @endif
                            </td>

                            <td>
                                @if ($published)
                                    <span class="template-version">
                                        V{{ $published->version }}
                                    </span>
                                @else
                                    <span class="template-muted">
                                        Not published
                                    </span>
                                @endif
                            </td>

                            <td>
                                <div class="template-status-stack">

                                    @if ($published)
                                        @if ($published->is_active)
                                            <span class="certificate-status certificate-status-active">
                                                Published
                                            </span>
                                        @else
                                            <span class="certificate-status certificate-status-inactive">
                                                Published - Inactive
                                            </span>
                                        @endif
                                    @endif

                                    @if ($draft)
                                        <span class="certificate-status template-status-draft">
                                            {{ $published ? 'Unpublished Changes' : 'Draft Only' }}
                                        </span>

                                        @if ($draft->base_version !== (int) ($published?->version ?? 0))
                                            <span class="certificate-status certificate-status-inactive">
                                                Outdated Draft
                                            </span>
                                        @endif
                                    @endif

                                    @if (!$published && !$draft)
                                        <span class="certificate-status template-status-unconfigured">
                                            Unconfigured
                                        </span>
                                    @endif

                                </div>
                            </td>

                            <td>
                                @if ($certificateType->is_active)
                                    <span class="certificate-status certificate-status-active">
                                        Active
                                    </span>
                                @else
                                    <span class="certificate-status certificate-status-inactive">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ number_format($certificateType->template_versions_count) }}
                            </td>

                            <td>
                                <div class="template-row-actions">

                                    <a href="{{ route('certificate-templates.edit', $certificateType) }}"
                                       class="certificate-button certificate-button-secondary">
                                        @if ($draft)
                                            Continue Draft
                                        @elseif ($published)
                                            Edit Template
                                        @else
                                            Configure Template
                                        @endif
                                    </a>

                                    @if ($certificateType->template_versions_count > 0)
                                        <a href="{{ route('certificate-templates.history', $certificateType) }}"
                                           class="template-history-link">
                                            History
                                        </a>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7"
                                class="certificate-empty">
                                No certificate templates match your filters.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="certificate-pagination">
            {{ $certificateTypes->links() }}
        </div>

    </section>

</div>

@endsection
