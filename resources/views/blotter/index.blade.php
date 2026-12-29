
@extends('layouts.app')

@section('title', 'Blotter Management | Barangay Bahaghari')
@section('page-title', 'Blotter Management')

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

    @if ($errors->any())
        <div class="blotter-alert blotter-alert-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="blotter-heading">
        <div>
            <p class="blotter-eyebrow">Barangay Records</p>

            <h2>Blotter Management</h2>

            <p class="blotter-subtitle">
                Manage complaints, incidents, mediation, and case resolutions.
            </p>
        </div>

        <a href="{{ route('blotter.create') }}"
           class="blotter-button blotter-button-primary">
            + New Blotter Record
        </a>
    </section>

    <section class="blotter-statistics"
             aria-label="Blotter statistics">

        <div class="blotter-stat-card">
            <span>Total Records</span>
            <strong>{{ number_format($statistics['total']) }}</strong>
            <small>All registered cases</small>
        </div>

        <div class="blotter-stat-card blotter-stat-open">
            <span>Open Cases</span>
            <strong>{{ number_format($statistics['open']) }}</strong>
            <small>Awaiting action</small>
        </div>

        <div class="blotter-stat-card blotter-stat-ongoing">
            <span>Ongoing Cases</span>
            <strong>{{ number_format($statistics['ongoing']) }}</strong>
            <small>Under investigation or mediation</small>
        </div>

        <div class="blotter-stat-card blotter-stat-settled">
            <span>Settled Cases</span>
            <strong>{{ number_format($statistics['settled']) }}</strong>
            <small>Successfully resolved</small>
        </div>

        <div class="blotter-stat-card blotter-stat-referred">
            <span>Referred Cases</span>
            <strong>{{ number_format($statistics['referred']) }}</strong>
            <small>Referred to another authority</small>
        </div>

    </section>

    <form method="GET"
          action="{{ route('blotter.index') }}"
          class="blotter-filters"
          id="blotter-filter-form">

        <label class="blotter-search">
            <span>Search records</span>

            <input type="search"
                   name="search"
                   maxlength="120"
                   value="{{ $filters['search'] ?? '' }}"
                   placeholder="Blotter number, resident, or location">
        </label>

        <label>
            <span>Case status</span>

            <select name="status">
                <option value="">All statuses</option>

                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}"
                        @selected(($filters['status'] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            <span>Date from</span>

            <input type="date"
                   name="date_from"
                   id="blotter-date-from"
                   value="{{ $filters['date_from'] ?? '' }}">
        </label>

        <label>
            <span>Date to</span>

            <input type="date"
                   name="date_to"
                   id="blotter-date-to"
                   value="{{ $filters['date_to'] ?? '' }}">
        </label>

        <div class="blotter-filter-actions">

            <button type="submit"
                    class="blotter-button blotter-button-secondary">
                Apply Filters
            </button>

            <a href="{{ route('blotter.index') }}"
               class="blotter-clear">
                Clear
            </a>

        </div>

    </form>

    <section class="blotter-ledger">

        <div class="blotter-ledger-header">
            <div>
                <h3>Registered Blotter Records</h3>

                <p>
                    Official barangay complaint and incident records.
                </p>
            </div>

            <span>
                {{ number_format($records->total()) }} records
            </span>
        </div>

        <div class="blotter-table-scroll">

            <table class="blotter-table">

                <thead>
                    <tr>
                        <th>Blotter Number</th>
                        <th>Incident Date</th>
                        <th>Complainant</th>
                        <th>Respondent</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($records as $record)

                        <tr>

                            <td>
                                <strong>
                                    {{ $record->blotter_number }}
                                </strong>

                                <small>
                                    Recorded {{ $record->created_at->copy()->timezone('Asia/Manila')->format('M d, Y') }}
                                </small>
                            </td>

                            <td>
                                {{ $record->incident_date->format('M d, Y') }}

                                @if ($record->incident_time)
                                    <small>
                                        {{ \Illuminate\Support\Carbon::parse($record->incident_time)->format('h:i A') }}
                                    </small>
                                @endif
                            </td>

                            <td>
                                @if ($record->complainant)

                                    {{ $record->complainant->first_name }}
                                    {{ $record->complainant->last_name }}

                                    <small>
                                        {{ $record->complainant->resident_code }}
                                    </small>

                                @else

                                    <span class="blotter-muted">
                                        Unavailable
                                    </span>

                                @endif
                            </td>

                            <td>
                                @if ($record->respondent)

                                    {{ $record->respondent->first_name }}
                                    {{ $record->respondent->last_name }}

                                    <small>
                                        {{ $record->respondent->resident_code }}
                                    </small>

                                @else

                                    <span class="blotter-muted">
                                        Unavailable
                                    </span>

                                @endif
                            </td>

                            <td>
                                {{ $record->location }}
                            </td>

                            <td>
                                <span class="blotter-status blotter-status-{{ $record->status }}">
                                    {{ $statuses[$record->status] ?? ucfirst($record->status) }}
                                </span>
                            </td>

                            <td>

                                <div class="blotter-actions">

                                    <a href="{{ route('blotter.show', $record) }}">
                                        View
                                    </a>

                                    @if (in_array($record->status, ['open', 'ongoing'], true))

                                        <a href="{{ route('blotter.edit', $record) }}">
                                            Edit
                                        </a>

                                    @endif

                                    @if (
                                        auth()->user()->isAdmin()
                                        && $record->status === 'open'
                                        && blank($record->action_taken)
                                    )

                                        <form method="POST"
                                              action="{{ route('blotter.destroy', $record) }}"
                                              data-blotter-delete-form>

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="blotter-delete-link">
                                                Delete
                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7"
                                class="blotter-empty">

                                <strong>No blotter records found.</strong>

                                <p>
                                    Register a new complaint or adjust your search filters.
                                </p>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="blotter-pagination">

            @if ($records->total() > 0)

                <p class="blotter-pagination-summary">
                    Showing {{ $records->firstItem() ?? 0 }}
                    to {{ $records->lastItem() ?? 0 }}
                    of {{ $records->total() }} records
                </p>

            @else

                <p class="blotter-pagination-summary">
                    Showing 0 records
                </p>

            @endif

            @if ($records->hasPages())

                <nav class="blotter-pagination-controls"
                     aria-label="Blotter pagination">

                    @if ($records->onFirstPage())

                        <span class="blotter-page-disabled">
                            Previous
                        </span>

                    @else

                        <a href="{{ $records->previousPageUrl() }}">
                            Previous
                        </a>

                    @endif

                    <span class="blotter-page-current">
                        Page {{ $records->currentPage() }}
                        of {{ $records->lastPage() }}
                    </span>

                    @if ($records->hasMorePages())

                        <a href="{{ $records->nextPageUrl() }}">
                            Next
                        </a>

                    @else

                        <span class="blotter-page-disabled">
                            Next
                        </span>

                    @endif

                </nav>

            @endif

        </div>

    </section>

@endsection
