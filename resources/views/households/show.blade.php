
@extends('layouts.app')

@section('title', 'Household Details | Barangay Bahaghari')
@section('page-title', 'Household Details')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/households.css') }}">

    <style>
        .household-details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }

        .household-profile-card {
            padding: 20px;
        }

        .household-profile-card h3 {
            margin: 0 0 16px;
            color: #111827;
            font-size: 1rem;
        }

        .household-detail-item {
            padding: 11px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .household-detail-item:last-child {
            border-bottom: 0;
        }

        .household-detail-label {
            display: block;
            margin-bottom: 4px;
            color: #6b7280;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .household-detail-value {
            color: #111827;
            font-weight: 600;
        }

        .household-section-heading {
            margin: 24px 0 12px;
            color: #111827;
            font-size: 1.1rem;
        }

        .household-back-link {
            color: #04391a;
            font-weight: 650;
            text-decoration: none;
        }

        .household-back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 700px) {
            .household-details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')

    @if (session('success'))
        <p class="household-alert household-alert-success" role="status">
            {{ session('success') }}
        </p>
    @endif

    @if (session('error'))
        <p class="household-alert household-alert-error" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <div class="household-heading">
        <div>
            <p class="household-eyebrow">Barangay Records</p>
            <h2>Household Details</h2>
            <p class="household-subtitle">
                View household information and its registered members.
            </p>
        </div>

        <div class="household-heading-actions">
            <a href="{{ route('households.index') }}"
               class="household-button household-button-secondary">
                Back to Registry
            </a>

            <a href="{{ route('households.edit', $household) }}"
               class="household-button household-button-primary">
                Edit Household
            </a>
        </div>
    </div>

    <div class="household-details-grid">

        <section class="household-profile-card">
            <h3>Household Information</h3>

            <div class="household-detail-item">
                <span class="household-detail-label">Household Code</span>
                <span class="household-detail-value">
                    {{ $household->household_code }}
                </span>
            </div>

            <div class="household-detail-item">
                <span class="household-detail-label">House Number</span>
                <span class="household-detail-value">
                    {{ $household->house_number ?: 'Not provided' }}
                </span>
            </div>

            <div class="household-detail-item">
                <span class="household-detail-label">Street</span>
                <span class="household-detail-value">
                    {{ $household->street ?: 'Not provided' }}
                </span>
            </div>

            <div class="household-detail-item">
                <span class="household-detail-label">Purok</span>
                <span class="household-detail-value">
                    {{ $household->purok?->name ?? 'Not assigned' }}
                </span>
            </div>
        </section>

        <section class="household-profile-card">
            <h3>Household Head</h3>

            @if ($household->headResident)
                @php
                    $head = $household->headResident;

                    $headName = trim(implode(' ', array_filter([
                        $head->first_name,
                        $head->middle_name,
                        $head->last_name,
                        $head->suffix,
                    ])));
                @endphp

                <div class="household-detail-item">
                    <span class="household-detail-label">Full Name</span>
                    <span class="household-detail-value">
                        {{ $headName }}
                    </span>
                </div>

                <div class="household-detail-item">
                    <span class="household-detail-label">Resident Code</span>
                    <span class="household-detail-value">
                        {{ $head->resident_code ?? 'Not assigned' }}
                    </span>
                </div>
            @else
                <p class="household-muted">
                    No household head has been assigned.
                </p>
            @endif
        </section>

    </div>

    <section class="household-ledger">

        <div class="household-ledger-header">
            <div>
                <h3>Registered Household Members</h3>
                <p>Residents associated with this household.</p>
            </div>

            <span>
                {{ $household->residents->count() }}
                {{ $household->residents->count() === 1 ? 'member' : 'members' }}
            </span>
        </div>

        <div class="household-table-scroll">
            <table class="household-table">
                <thead>
                    <tr>
                        <th>Resident Code</th>
                        <th>Full Name</th>
                        <th>Sex</th>
                        <th>Birth Date</th>
                        <th>Civil Status</th>
                        <th>Household Role</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($household->residents as $resident)
                        @php
                            $fullName = trim(implode(' ', array_filter([
                                $resident->first_name,
                                $resident->middle_name,
                                $resident->last_name,
                                $resident->suffix,
                            ])));
                        @endphp

                        <tr>
                            <td>
                                <strong>
                                    {{ $resident->resident_code ?? '—' }}
                                </strong>
                            </td>

                            <td>{{ $fullName }}</td>

                            <td>{{ ucfirst($resident->sex ?? '—') }}</td>

                            <td>
                                {{ $resident->birth_date?->format('M d, Y') ?? '—' }}
                            </td>

                            <td>
                                {{ ucfirst($resident->civil_status ?? '—') }}
                            </td>

                            <td>
                                @if ($resident->id === $household->head_resident_id)
                                    <span class="household-member-count">
                                        Household Head
                                    </span>
                                @else
                                    Member
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="household-empty">
                                No residents are currently registered
                                under this household.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </section>

    <div style="margin-top: 20px;">
        <a href="{{ route('households.index') }}"
           class="household-back-link">
            ← Back to Household Registry
        </a>
    </div>

@endsection
