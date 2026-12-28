
@extends('layouts.app')

@section('title', 'Certificate Requests | Barangay Records')
@section('page-title', 'Certificate Requests')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-requests.css') }}">
@endpush

@section('content')

    @if (session('success'))
        <div class="request-alert request-alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="request-alert request-alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <section class="request-heading">
        <div>
            <p class="request-eyebrow">Barangay Services</p>
            <h2>Certificate Requests</h2>
            <p class="request-subtitle">
                Manage, review, and monitor resident certificate applications.
            </p>
        </div>

        <a href="{{ route('certificates.create') }}"
           class="request-button request-button-primary">
            + New Certificate Request
        </a>
    </section>

    <form method="GET"
          action="{{ route('certificates.index') }}"
          class="request-filters">

        <label class="request-search">
            <span>Search Requests</span>
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Control number, resident, certificate, or purpose">
        </label>

        <label>
            <span>Request Status</span>
            <select name="status">
                <option value="">All Statuses</option>

                @foreach (['pending', 'approved', 'rejected', 'released'] as $status)
                    <option value="{{ $status }}"
                        @selected(($filters['status'] ?? '') === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </label>

        <div class="request-filter-actions">
            <button type="submit"
                    class="request-button request-button-secondary">
                Apply Filters
            </button>

            <a href="{{ route('certificates.index') }}"
               class="request-clear">
                Clear
            </a>
        </div>
    </form>

    <section class="request-ledger">

        <div class="request-ledger-header">
            <div>
                <h3>Registered Certificate Requests</h3>
                <p>Resident applications and their current processing status.</p>
            </div>

            <span>
                {{ number_format($certificateRequests->total()) }} records
            </span>
        </div>

        <div class="request-table-scroll">
            <table class="request-table">
                <thead>
                    <tr>
                        <th>Control Number</th>
                        <th>Resident</th>
                        <th>Certificate</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($certificateRequests as $certificateRequest)
                        <tr>
                            <td>
                                <strong>
                                    {{ $certificateRequest->control_number }}
                                </strong>
                            </td>

                            <td>
                                @if ($certificateRequest->resident)
                                    {{ $certificateRequest->resident->last_name }},
                                    {{ $certificateRequest->resident->first_name }}

                                    <small>
                                        {{ $certificateRequest->resident->resident_code }}
                                    </small>
                                @else
                                    <span class="request-muted">
                                        Resident unavailable
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $certificateRequest->certificateType?->name ?? 'Unavailable' }}
                            </td>

                            <td>
                                {{ $certificateRequest->requested_at?->copy()->timezone('Asia/Manila')->format('M d, Y') ?? '—' }}
                            </td>

                            <td>
                                <span class="request-status request-status-{{ $certificateRequest->status }}">
                                    {{ ucfirst($certificateRequest->status) }}
                                </span>
                            </td>

                            <td class="request-actions">
                                <a href="{{ route('certificates.show', $certificateRequest) }}">
                                    View
                                </a>

                                @if (in_array($certificateRequest->status, ['pending', 'approved']))
                                    <a href="{{ route('certificates.edit', $certificateRequest) }}">
                                        Process
                                    </a>
                                @endif

                                @can('isAdmin')
                                    <form
                                        method="POST"
                                        action="{{ route('certificates.destroy', $certificateRequest) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this certificate request?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="request-delete-link">
                                            Delete
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="request-empty">
                                No certificate requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="request-pagination">
            {{ $certificateRequests->links() }}
        </div>

    </section>

@endsection
