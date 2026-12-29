
@extends('layouts.app')

@section('title', 'Certificate Types | Barangay Records')
@section('page-title', 'Certificate Types')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-types.css') }}">
@endpush

@section('content')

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

    {{-- Page Heading --}}
    <section class="certificate-heading">
        <div>
            <p class="certificate-eyebrow">Barangay Services</p>
            <h2>Certificate Types</h2>
            <p class="certificate-subtitle">
                View and manage the certificates and clearances offered by the barangay.
            </p>
        </div>

        @can('isAdmin')
            <a href="{{ route('certificate-types.create') }}"
               class="certificate-button certificate-button-primary">
                + Add Certificate Type
            </a>
        @endcan
    </section>

    {{-- Search and Filters --}}
    <form method="GET"
          action="{{ route('certificate-types.index') }}"
          class="certificate-filters">

        <label class="certificate-search">
            <span>Search certificate</span>
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search by code or certificate name">
        </label>

        <label>
            <span>Status</span>
            <select name="status">
                <option value="">All statuses</option>
                <option value="active"
                    @selected(($filters['status'] ?? '') === 'active')>
                    Active
                </option>
                <option value="inactive"
                    @selected(($filters['status'] ?? '') === 'inactive')>
                    Inactive
                </option>
            </select>
        </label>

        <div class="certificate-filter-actions">
            <button type="submit"
                    class="certificate-button certificate-button-secondary">
                Apply Filters
            </button>

            <a href="{{ route('certificate-types.index') }}"
               class="certificate-clear">
                Clear
            </a>
        </div>
    </form>

    {{-- Certificate Types Table --}}
    <section class="certificate-ledger">

        <div class="certificate-ledger-header">
            <div>
                <h3>Registered Certificate Types</h3>
                <p>Available barangay certificates and corresponding fees.</p>
            </div>

            <span>
                {{ number_format($certificateTypes->total()) }} records
            </span>
        </div>

        <div class="certificate-table-scroll">
            <table class="certificate-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Certificate Name</th>
                        <th>Description</th>
                        <th>Fee</th>
                        <th>Status</th>
                        <th>Requests</th>
                        @can('isAdmin')
                            <th>Actions</th>
                        @endcan
                    </tr>
                </thead>

                <tbody>
                    @forelse ($certificateTypes as $certificateType)
                        <tr>
                            <td>
                                <strong>{{ $certificateType->code }}</strong>
                            </td>

                            <td>
                                <strong>{{ $certificateType->name }}</strong>
                            </td>

                            <td>
                                {{ $certificateType->description ?: 'No description' }}
                            </td>

                            <td class="certificate-fee">
                                ₱{{ number_format((float) $certificateType->fee, 2) }}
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
                                {{ number_format($certificateType->requests_count) }}
                            </td>

                            @can('isAdmin')
                                <td class="certificate-actions">
                                    <a href="{{ route('certificate-types.edit', $certificateType) }}">
                                        Edit
                                    </a>

                                    @if ($certificateType->requests_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('certificate-types.destroy', $certificateType) }}"
                                            onsubmit="return confirm('Are you sure you want to delete this certificate type?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="certificate-delete-link">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 7 : 6 }}"
                                class="certificate-empty">
                                No certificate types found.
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

@endsection
