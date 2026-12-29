
@extends('layouts.app')

@section('title', 'Blotter Record Details | Barangay Bahaghari')
@section('page-title', 'Blotter Record Details')

@push('styles')
    <link rel="stylesheet"
          href="{{ asset('css/blotter.css') }}?v={{ filemtime(public_path('css/blotter.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/blotter.js') }}" defer></script>
@endpush

@section('content')

    @if (session('success'))
        <p class="blotter-alert blotter-alert-success" role="status">
            {{ session('success') }}
        </p>
    @endif

    @if (session('error'))
        <p class="blotter-alert blotter-alert-error" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <section class="blotter-heading">

        <div>
            <p class="blotter-eyebrow">Official Blotter Record</p>

            <h2>{{ $blotterRecord->blotter_number }}</h2>

            <span class="blotter-status blotter-status-{{ $blotterRecord->status }}">
                {{ $statuses[$blotterRecord->status] ?? ucfirst($blotterRecord->status) }}
            </span>
        </div>

        <div class="blotter-heading-actions">

            <a href="{{ route('blotter.index') }}"
               class="blotter-button blotter-button-secondary">
                Back to Records
            </a>

            @if (in_array($blotterRecord->status, ['open', 'ongoing'], true))

                <a href="{{ route('blotter.edit', $blotterRecord) }}"
                   class="blotter-button blotter-button-primary">
                    Edit Record
                </a>

            @endif

        </div>

    </section>

    @if (in_array($blotterRecord->status, ['settled', 'referred'], true))
        <p class="blotter-alert blotter-alert-success">
            This case has been finalized and is preserved as a historical record.
        </p>
    @endif

    <section class="blotter-profile-card">

        <div class="blotter-form-section">

            <h3>Involved Parties</h3>

            <div class="blotter-detail-grid">

                <div class="blotter-detail-item">
                    <span>Complainant</span>

                    <strong>
                        @if ($blotterRecord->complainant)
                            {{ $blotterRecord->complainant->first_name }}
                            {{ $blotterRecord->complainant->middle_name }}
                            {{ $blotterRecord->complainant->last_name }}
                            {{ $blotterRecord->complainant->suffix }}
                        @else
                            Unavailable
                        @endif
                    </strong>

                    @if ($blotterRecord->complainant)
                        <p class="blotter-muted">
                            {{ $blotterRecord->complainant->resident_code }}
                        </p>
                    @endif
                </div>

                <div class="blotter-detail-item">
                    <span>Respondent</span>

                    <strong>
                        @if ($blotterRecord->respondent)
                            {{ $blotterRecord->respondent->first_name }}
                            {{ $blotterRecord->respondent->middle_name }}
                            {{ $blotterRecord->respondent->last_name }}
                            {{ $blotterRecord->respondent->suffix }}
                        @else
                            Unavailable
                        @endif
                    </strong>

                    @if ($blotterRecord->respondent)
                        <p class="blotter-muted">
                            {{ $blotterRecord->respondent->resident_code }}
                        </p>
                    @endif
                </div>

            </div>

        </div>

        <div class="blotter-form-section">

            <h3>Incident Information</h3>

            <div class="blotter-detail-grid">

                <div class="blotter-detail-item">
                    <span>Incident Date</span>

                    <strong>
                        {{ $blotterRecord->incident_date->format('F d, Y') }}
                    </strong>
                </div>

                <div class="blotter-detail-item">
                    <span>Incident Time</span>

                    <strong>
                        {{ $blotterRecord->incident_time
                            ? \Illuminate\Support\Carbon::parse($blotterRecord->incident_time)->format('h:i A')
                            : 'Not specified' }}
                    </strong>
                </div>

                <div class="blotter-detail-item blotter-field-wide">
                    <span>Incident Location</span>

                    <strong>{{ $blotterRecord->location }}</strong>
                </div>

                <div class="blotter-detail-item blotter-field-wide">
                    <span>Incident Description</span>

                    <p class="blotter-description">{{ $blotterRecord->incident_description }}</p>
                </div>

            </div>

        </div>

        <div class="blotter-form-section">

            <h3>Case Resolution and Action Taken</h3>

            <div class="blotter-detail-grid">

                <div class="blotter-detail-item">
                    <span>Current Status</span>

                    <strong>
                        {{ $statuses[$blotterRecord->status] ?? ucfirst($blotterRecord->status) }}
                    </strong>
                </div>

                <div class="blotter-detail-item blotter-field-wide">
                    <span>Action Taken</span>

                    <p class="blotter-description">{{ $blotterRecord->action_taken ?: 'No action recorded yet.' }}</p>
                </div>

            </div>

        </div>

        <div class="blotter-form-section">

            <h3>Record Information</h3>

            <div class="blotter-detail-grid">

                <div class="blotter-detail-item">
                    <span>Recorded By</span>

                    <strong>
                        {{ $blotterRecord->recorder?->name ?? 'Unavailable' }}
                    </strong>
                </div>

                <div class="blotter-detail-item">
                    <span>Blotter Reference Number</span>

                    <strong>{{ $blotterRecord->blotter_number }}</strong>
                </div>

                <div class="blotter-detail-item">
                    <span>Date Registered</span>

                    <strong>
                        {{ $blotterRecord->created_at->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') }}
                    </strong>
                </div>

                <div class="blotter-detail-item">
                    <span>Last Updated</span>

                    <strong>
                        {{ $blotterRecord->updated_at->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') }}
                    </strong>
                </div>

            </div>

        </div>

        @if (
            auth()->user()->isAdmin()
            && $blotterRecord->status === 'open'
            && blank($blotterRecord->action_taken)
        )

            <div class="blotter-form-actions">

                <form method="POST"
                      action="{{ route('blotter.destroy', $blotterRecord) }}"
                      data-blotter-delete-form>

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="blotter-button blotter-button-danger">
                        Delete Record
                    </button>

                </form>

            </div>

        @endif

    </section>

@endsection
