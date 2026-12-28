
@extends('layouts.app')

@section('title', 'Certificate Registry | Barangay Records')
@section('page-title', 'Certificate Registry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-requests.css') }}">

    <style>
        .registry-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .registry-stat {
            background: #fff;
            border: 1px solid #e5e9e5;
            border-radius: 12px;
            padding: 20px;
        }

        .registry-stat-label {
            display: block;
            color: #647067;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .registry-stat-value {
            color: #28583d;
            font-size: 28px;
            font-weight: 700;
        }

        .registry-search-form {
            display: flex;
            align-items: end;
            gap: 12px;
            flex-wrap: wrap;
            background: #fff;
            border: 1px solid #e5e9e5;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }

        .registry-search-field {
            flex: 1;
            min-width: 240px;
        }

        .registry-search-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .registry-search-field input {
            width: 100%;
            min-height: 43px;
            padding: 10px 13px;
            border: 1px solid #d8dfd9;
            border-radius: 7px;
            background: #fff;
        }

        .registry-search-field input:focus {
            outline: 2px solid #28583d;
            outline-offset: 1px;
        }

        .registry-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 17px;
            border-radius: 7px;
            border: 1px solid #28583d;
            background: #28583d;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .registry-button:hover {
            background: #1d442e;
            color: #fff;
        }

        .registry-button-secondary {
            background: #fff;
            color: #28583d;
        }

        .registry-button-secondary:hover {
            background: #f0f5f1;
            color: #28583d;
        }

        .registry-ledger {
            background: #fff;
            border: 1px solid #e5e9e5;
            border-radius: 12px;
            overflow: hidden;
        }

        .registry-ledger-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 20px;
            border-bottom: 1px solid #e9ede9;
        }

        .registry-ledger-header h3 {
            margin: 0 0 5px;
            font-size: 17px;
        }

        .registry-ledger-header p {
            margin: 0;
            color: #758078;
            font-size: 13px;
        }

        .registry-count {
            color: #647067;
            font-size: 13px;
            white-space: nowrap;
        }

        .registry-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .registry-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .registry-table th {
            padding: 14px 16px;
            background: #f7f9f7;
            color: #5d6b61;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .registry-table td {
            padding: 16px;
            border-top: 1px solid #edf0ed;
            font-size: 13px;
            vertical-align: middle;
        }

        .registry-table tbody tr:hover {
            background: #fafcfb;
        }

        .registry-certificate-number {
            color: #28583d;
            font-weight: 700;
        }

        .registry-secondary-text {
            display: block;
            color: #7b867e;
            font-size: 12px;
            margin-top: 4px;
        }

        .registry-type {
            font-weight: 600;
        }

        .registry-version {
            display: inline-block;
            margin-top: 5px;
            padding: 3px 7px;
            border-radius: 5px;
            background: #edf4ee;
            color: #28583d;
            font-size: 10px;
        }

        .registry-download {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 6px;
            background: #28583d;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .registry-download:hover {
            background: #1d442e;
            color: #fff;
        }

        .registry-empty {
            padding: 55px 20px !important;
            text-align: center;
            color: #758078;
        }

        .registry-empty strong {
            display: block;
            color: #39463d;
            font-size: 16px;
            margin-bottom: 7px;
        }

        .registry-pagination {
            padding: 18px 20px;
            border-top: 1px solid #edf0ed;
        }

        .registry-alert {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 13px;
        }

        .registry-alert-success {
            background: #eaf5ec;
            color: #245b35;
        }

        .registry-alert-error {
            background: #fff0ef;
            color: #9c3029;
        }

        .registry-heading-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        @media (max-width: 700px) {
            .registry-stats {
                grid-template-columns: 1fr;
            }

            .registry-ledger-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .registry-search-form {
                align-items: stretch;
                flex-direction: column;
            }

            .registry-search-field {
                min-width: 100%;
            }

            .registry-heading-actions {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')

    {{-- SUCCESS AND ERROR MESSAGES --}}

    @if (session('success'))
        <div class="registry-alert registry-alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="registry-alert registry-alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="registry-alert registry-alert-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- PAGE HEADING --}}

    <section class="request-heading">
        <div>
            <p class="request-eyebrow">Barangay Records Management</p>

            <h2>Issued Certificate Registry</h2>

            <p class="request-subtitle">
                Search, retrieve, and download officially issued
                barangay certificates stored in the system.
            </p>
        </div>

        <div class="registry-heading-actions">
            <a href="{{ route('certificates.index') }}"
               class="registry-button registry-button-secondary">
                Certificate Requests
            </a>

            <a href="{{ route('certificates.create') }}"
               class="registry-button">
                + New Request
            </a>
        </div>
    </section>

    {{-- REGISTRY SUMMARY --}}

    <section class="registry-stats">

        <div class="registry-stat">
            <span class="registry-stat-label">
                Total Issued Certificates
            </span>

            <div class="registry-stat-value">
                {{ number_format($totalCertificates) }}
            </div>
        </div>

        <div class="registry-stat">
            <span class="registry-stat-label">
                Certificates Displayed
            </span>

            <div class="registry-stat-value">
                {{ number_format($certificates->count()) }}
            </div>
        </div>

        <div class="registry-stat">
            <span class="registry-stat-label">
                Current Page
            </span>

            <div class="registry-stat-value">
                {{ $certificates->currentPage() }}
            </div>
        </div>

    </section>

    {{-- SEARCH --}}

    <form method="GET"
          action="{{ route('certificates.issued.index') }}"
          class="registry-search-form">

        <div class="registry-search-field">

            <label for="registry-search">
                Search Issued Certificates
            </label>

            <input
                type="search"
                id="registry-search"
                name="search"
                value="{{ $search }}"
                placeholder="Certificate number, resident name, resident code, or certificate type..."
                autocomplete="off">

        </div>

        <button type="submit" class="registry-button">
            Search
        </button>

        <a href="{{ route('certificates.issued.index') }}"
           class="registry-button registry-button-secondary">
            Clear
        </a>

    </form>

    {{-- CERTIFICATE RECORDS --}}

    <section class="registry-ledger">

        <div class="registry-ledger-header">

            <div>
                <h3>Official Certificate Records</h3>

                <p>
                    Only officially issued certificates are listed here.
                </p>
            </div>

            <span class="registry-count">
                {{ number_format($certificates->total()) }} matching records
            </span>

        </div>

        <div class="registry-table-wrapper">

            <table class="registry-table">

                <thead>
                    <tr>
                        <th>Certificate Number</th>
                        <th>Resident</th>
                        <th>Certificate Type</th>
                        <th>Request Control No.</th>
                        <th>Date Issued</th>
                        <th>Issued By</th>
                        <th>PDF Document</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($certificates as $certificate)

                        @php
                            $resident = $certificate->resident;

                            $residentName = $resident
                                ? trim(implode(' ', array_filter([
                                    $resident->first_name,
                                    $resident->middle_name,
                                    $resident->last_name,
                                    $resident->suffix,
                                ])))
                                : 'Resident unavailable';
                        @endphp

                        <tr>

                            {{-- CERTIFICATE NUMBER --}}

                            <td>
                                <span class="registry-certificate-number">
                                    {{ $certificate->certificate_number }}
                                </span>

                                <span class="registry-secondary-text">
                                    Template: {{ $certificate->template_code }}
                                </span>
                            </td>

                            {{-- RESIDENT --}}

                            <td>
                                <strong>{{ $residentName }}</strong>

                                @if ($resident?->resident_code)
                                    <span class="registry-secondary-text">
                                        {{ $resident->resident_code }}
                                    </span>
                                @endif
                            </td>

                            {{-- CERTIFICATE TYPE --}}

                            <td>
                                <span class="registry-type">
                                    {{ $certificate->certificateType?->name ?? 'Unavailable' }}
                                </span>

                                <span class="registry-version">
                                    Template v{{ $certificate->template_version }}
                                </span>
                            </td>

                            {{-- REQUEST CONTROL NUMBER --}}

                            <td>
                                {{ $certificate->certificateRequest?->control_number ?? 'N/A' }}
                            </td>

                            {{-- DATE ISSUED --}}

                            <td>
                                {{ $certificate->issued_at?->copy()->timezone('Asia/Manila')->format('M d, Y') ?? 'N/A' }}

                                <span class="registry-secondary-text">
                                    {{ $certificate->issued_at?->copy()->timezone('Asia/Manila')->format('h:i A') ?? '' }}
                                </span>
                            </td>

                            {{-- ISSUING PERSONNEL --}}

                            <td>
                                {{ $certificate->issuer?->name ?? 'Unavailable' }}
                            </td>

                            {{-- DOWNLOAD --}}

                            <td>
                                <a
                                    href="{{ route('certificates.issued.download', $certificate) }}"
                                    class="registry-download">

                                    <span aria-hidden="true">↓</span>
                                    Download PDF

                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="registry-empty">

                                <strong>
                                    @if ($search !== '')
                                        No matching certificates found.
                                    @else
                                        No issued certificates yet.
                                    @endif
                                </strong>

                                @if ($search !== '')
                                    Try another certificate number,
                                    resident name, or certificate type.
                                @else
                                    Officially issued certificates will
                                    automatically appear here.
                                @endif

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}

        @if ($certificates->hasPages())

            <div class="registry-pagination">
                {{ $certificates->links() }}
            </div>

        @endif

    </section>

@endsection
