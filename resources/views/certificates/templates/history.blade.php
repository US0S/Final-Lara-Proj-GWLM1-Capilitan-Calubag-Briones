
@extends('layouts.app')

@section('title', 'Certificate Template History')
@section('page-title', 'Certificate Template History')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-templates.css') }}">
    <link rel="stylesheet" href="{{ asset('css/certificate-template-editor.css') }}">
@endpush

@section('content')

<div class="template-editor">

    <div class="editor-heading">
        <div>
            <span class="editor-eyebrow">CERTIFICATE MANAGEMENT</span>
            <h1>Version History</h1>
            <p>{{ $certificateType->name }} ({{ $certificateType->code }})</p>
        </div>

        <div class="editor-actions">
            <a href="{{ route('certificate-templates.index') }}"
               class="editor-button editor-button-secondary">
                Back to Templates
            </a>

            <a href="{{ route('certificate-templates.edit', $certificateType) }}"
               class="editor-button editor-button-primary">
                Edit Template
            </a>
        </div>
    </div>

    <div class="editor-status-grid">

        <div class="editor-status-card">
            <span>Certificate Code</span>
            <strong>{{ $certificateType->code }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Current Published Version</span>
            <strong>
                {{ $certificateType->templateSetting
                    ? 'V'.$certificateType->templateSetting->version
                    : 'Not published' }}
            </strong>
        </div>

        <div class="editor-status-card">
            <span>Recorded Versions</span>
            <strong>{{ $versions->total() }}</strong>
        </div>

        <div class="editor-status-card">
            <span>Certificate Type Status</span>
            <strong>
                {{ $certificateType->is_active ? 'Active' : 'Inactive' }}
            </strong>
        </div>

    </div>

    <div class="editor-alert editor-alert-info">
        <strong>Protected version history</strong><br>
        Published versions are preserved as read-only records.
        Changes to future templates do not modify previously issued certificates.
    </div>

    <section class="certificate-ledger">

        <div class="certificate-ledger-header">
            <div>
                <h3>Publication History</h3>
                <p>Review previous and current certificate template versions.</p>
            </div>

            <span>{{ $versions->total() }} records</span>
        </div>

        <div class="certificate-table-scroll">

            <table class="certificate-table">
                <thead>
                    <tr>
                        <th>Version</th>
                        <th>Status</th>
                        <th>Published Date</th>
                        <th>Published By</th>
                        <th>Change Summary</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($versions as $version)

                        <tr>
                            <td>
                                <span class="template-version">
                                    V{{ $version->version }}
                                </span>
                            </td>

                            <td>
                                @if($version->version === (int) ($certificateType->templateSetting?->version ?? 0))
                                    <span class="certificate-status certificate-status-active">
                                        Current
                                    </span>
                                @else
                                    <span class="certificate-status certificate-status-inactive">
                                        Historical
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $version->published_at?->copy()->timezone('Asia/Manila')->format('M d, Y - h:i A') ?? 'Not recorded' }}
                            </td>

                            <td>
                                {{ $version->publisher?->name ?? 'Not recorded' }}
                            </td>

                            <td style="white-space: normal; overflow-wrap: anywhere; min-width: 180px;">
                                {{ $version->change_summary ?? 'No change summary recorded.' }}
                            </td>

                            <td>
                                <a href="{{ route('certificate-templates.show-version', [
                                    'certificate_type' => $certificateType,
                                    'version' => $version->version
                                ]) }}"
                                   class="editor-button editor-button-secondary">
                                    View Details
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="certificate-empty">
                                No published versions have been recorded.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>

        </div>

        <div class="certificate-pagination">
            {{ $versions->links() }}
        </div>

    </section>

</div>

@endsection
