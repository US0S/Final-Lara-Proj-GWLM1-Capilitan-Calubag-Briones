@extends('layouts.app')

@section('title', 'Reports | Barangay Records')
@section('page-title', 'Certificate Request Report')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-report.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-report.js') }}" defer></script>
@endpush

@section('content')
    <section class="report-heading">
        <div>
            <p class="report-eyebrow">Barangay records</p>
            <h2>Certificate Request Report</h2>
            <p class="report-subtitle">Review certificate requests by date, status, resident, or certificate type.</p>
        </div>
        <button class="report-button report-button-primary no-print" type="button"
                data-report-print data-print-url="{{ route('admin.reports.print') }}">
            Print report
        </button>
    </section>

    <form class="report-filters no-print" method="GET" action="{{ route('admin.reports.index') }}" data-report-filter>
        <label>
            <span>From</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" data-date-from>
        </label>
        <label>
            <span>To</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" data-date-to>
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="report-search">
            <span>Search</span>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120"
                   placeholder="Resident, certificate, or control no.">
        </label>
        <div class="report-filter-actions">
            <button class="report-button report-button-primary" type="submit">Apply filters</button>
            <a class="report-clear" href="{{ route('admin.reports.index') }}">Clear</a>
        </div>
        <p class="report-date-error" data-date-error role="alert" hidden></p>
    </form>
    <p class="report-print-error no-print" data-print-error role="alert" hidden></p>

    <section class="report-summary" aria-label="Filtered request summary">
        <article class="report-card report-card-total">
            <span>Total filtered requests</span>
            <strong>{{ number_format($total) }}</strong>
        </article>
        @foreach ($statuses as $status => $label)
            <article class="report-card">
                <span>{{ $label }}</span>
                <strong>{{ number_format($statusCounts[$status]) }}</strong>
            </article>
        @endforeach
    </section>

    <section class="report-ledger" aria-label="Certificate requests">
        <div class="report-ledger-header">
            <div>
                <h3>Certificate requests</h3>
                <span>{{ number_format($requests->total()) }} matching records</span>
            </div>
            <p class="report-generated">Generated {{ now()->timezone('Asia/Manila')->format('M j, Y g:i A') }}</p>
        </div>
        <div class="report-table-scroll">
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Control no.</th>
                        <th scope="col">Resident</th>
                        <th scope="col">Certificate</th>
                        <th scope="col">Purpose</th>
                        <th scope="col">Status</th>
                        <th scope="col">Requested</th>
                        <th scope="col">Fee</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $certificateRequest)
                        <tr>
                            <td>{{ $certificateRequest->control_number }}</td>
                            <td>
                                <strong>{{ $certificateRequest->resident?->first_name }} {{ $certificateRequest->resident?->last_name }}</strong>
                                <small>
                                    {{ $certificateRequest->resident?->resident_code ?? 'Resident unavailable' }}
                                    @if ($certificateRequest->resident?->household?->household_code)
                                        &middot; Household {{ $certificateRequest->resident->household->household_code }}
                                    @endif
                                </small>
                            </td>
                            <td>{{ $certificateRequest->certificateType?->name ?? 'Certificate unavailable' }}</td>
                            <td>{{ $certificateRequest->purpose }}</td>
                            <td><span class="report-status report-status-{{ $certificateRequest->status }}">{{ \Illuminate\Support\Str::headline($certificateRequest->status) }}</span></td>
                            <td>{{ $certificateRequest->requested_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                            <td>₱{{ number_format((float) ($certificateRequest->certificateType?->fee ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td class="report-empty" colspan="7">No certificate requests match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="report-pagination no-print">{{ $requests->links('partials.pagination') }}</div>
    </section>
@endsection
