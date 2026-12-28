
@extends('layouts.app')

@section('title', 'Certificate Request Details | Barangay Records')
@section('page-title', 'Certificate Request Details')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-requests.css') }}">
@endpush

@section('content')

@php
    $certificateType = $certificateRequest->certificateType;

    $requiredFee = $certificateRequest->required_fee;

    $hasMissingFee = $requiredFee === null;

    $issuedCertificate = $issuedCertificate ?? $certificateRequest->issuedCertificate;

    $statusLabels = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'released' => 'Released',
    ];

    $statusLabel = $statusLabels[$certificateRequest->status]
        ?? ucfirst($certificateRequest->status);

    $statusClass = match ($certificateRequest->status) {
        'approved' => 'status-approved',
        'rejected' => 'status-rejected',
        'released' => 'status-released',
        default => 'status-pending',
    };

    $isPending = $certificateRequest->status === 'pending';
    $isApproved = $certificateRequest->status === 'approved';
    $isReleased = $certificateRequest->status === 'released';
    $isRejected = $certificateRequest->status === 'rejected';

    $requiresPayment = ! $hasMissingFee
        && (float) $requiredFee > 0;

    $hasPaidPayment = $certificateRequest->payments->contains(
        fn ($payment) => $payment->status === 'paid'
    );

    $isPaid = ! $hasMissingFee
        && (
            ! $requiresPayment
            || $certificateRequest->payments->contains(
                fn ($payment) =>
                    $payment->status === 'paid'
                    && (float) $payment->amount >= (float) $requiredFee
            )
        );

    $hasInsufficientPayment = $requiresPayment
        && $hasPaidPayment
        && ! $isPaid;

    $requiresReconciliation = $hasMissingFee
        || $hasInsufficientPayment
        || ($isReleased && ! $isPaid);

    $canRecordPayment = $isApproved
        && $requiresPayment
        && ! $isPaid
        && ! $hasPaidPayment
        && ! $issuedCertificate;

    $canRelease = $isApproved
        && $isPaid
        && ! $issuedCertificate;

    $canPreviewCertificate = $isReleased
        && $isPaid
        && ! $issuedCertificate;

    $formattedFee = $hasMissingFee
        ? 'Not recorded'
        : '₱'.number_format((float) $requiredFee, 2);

    $paymentStatus = match (true) {
        $hasMissingFee => 'Requires Reconciliation',
        $hasInsufficientPayment => 'Insufficient Payment',
        ! $requiresPayment => 'No Payment Required',
        $isPaid => 'Paid',
        default => 'Unpaid',
    };
@endphp

<section class="request-heading">
    <div>
        <p class="request-eyebrow">Certificate Application</p>

        <h2>{{ $certificateRequest->control_number }}</h2>

        <p class="request-subtitle">
            View the application details, payment records, and processing history.
        </p>
    </div>

    <a href="{{ route('certificates.index') }}"
       class="request-button request-button-secondary">
        Back to Requests
    </a>
</section>

@if (session('success'))
    <div class="request-alert request-alert-success">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="request-alert request-alert-error">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="request-alert request-alert-error">
        Please check the following errors.

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($requiresReconciliation)
    <div class="request-alert request-alert-error">
        <strong>Payment Reconciliation Required</strong>

        <p>
            @if ($hasMissingFee)
                The required certificate fee is missing from this request.
                Payment and new certificate issuance are unavailable until
                the record has been reviewed.
            @elseif ($hasInsufficientPayment)
                An existing payment record does not satisfy the stored
                certificate fee. This request requires administrative review.
            @else
                This request is already marked as released, but its
                required payment has not been completed.
                New certificate issuance is unavailable until the
                payment record has been reconciled.
            @endif
        </p>

        <p>
            Existing request information and payment records have been preserved.
        </p>
    </div>
@endif

<section class="request-form">

    {{-- REQUEST INFORMATION --}}
    <div class="request-form-section">

        <h3>Request Information</h3>

        <div class="request-form-grid">

            <div class="request-field">
                <label>Control Number</label>
                <p>{{ $certificateRequest->control_number }}</p>
            </div>

            <div class="request-field">
                <label>Request Status</label>

                <p>
                    <span class="request-status {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </p>
            </div>

            <div class="request-field">
                <label>Resident Name</label>

                <p>
                    {{ $certificateRequest->resident->last_name }},
                    {{ $certificateRequest->resident->first_name }}
                    {{ $certificateRequest->resident->middle_name }}
                    {{ $certificateRequest->resident->suffix }}
                </p>
            </div>

            <div class="request-field">
                <label>Resident Code</label>
                <p>{{ $certificateRequest->resident->resident_code }}</p>
            </div>

            <div class="request-field">
                <label>Certificate Type</label>
                <p>{{ $certificateType->name }}</p>
            </div>

            <div class="request-field">
                <label>Certificate Fee</label>

                <p>{{ $formattedFee }}</p>

                <small class="request-help">
                    Stored fee for this certificate request.
                </small>
            </div>

            <div class="request-field-wide">
                <label>Purpose of Request</label>
                <p>{{ $certificateRequest->purpose }}</p>
            </div>

            <div class="request-field">
                <label>Date Requested</label>

                <p>
                    {{ $certificateRequest->requested_at?->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') ?? 'Not available' }}
                </p>
            </div>

            <div class="request-field">
                <label>Processed By</label>

                <p>
                    {{ $certificateRequest->processor?->name ?? 'Not yet processed' }}
                </p>
            </div>

            <div class="request-field">
                <label>Processing Date</label>

                <p>
                    {{ $certificateRequest->processed_at?->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') ?? 'Not yet processed' }}
                </p>
            </div>

            <div class="request-field">
                <label>Release Date</label>

                <p>
                    {{ $certificateRequest->released_at?->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') ?? 'Not yet released' }}
                </p>
            </div>

            <div class="request-field-wide">
                <label>Processing Remarks</label>

                <p>
                    {{ $certificateRequest->remarks ?: 'No remarks provided.' }}
                </p>
            </div>

        </div>
    </div>

    {{-- PAYMENT INFORMATION --}}
    <div class="request-form-section">

        <h3>Payment Information</h3>

        @if ($hasMissingFee)

            <div class="request-alert request-alert-error">
                The required fee is missing. Administrative review is required.
            </div>

        @elseif ($hasInsufficientPayment)

            <div class="request-alert request-alert-error">
                The recorded payment is insufficient to satisfy the
                required certificate fee. Administrative review is required.
            </div>

        @elseif (! $requiresPayment)

            <div class="request-alert request-alert-success">
                This certificate is free of charge. No payment is required.
            </div>

        @elseif ($isPaid)

            <div class="request-alert request-alert-success">
                The required certificate payment has been completed.
            </div>

        @elseif ($isRejected)

            <div class="request-alert request-alert-error">
                This certificate request has been rejected.
                Payment cannot be recorded.
            </div>

        @elseif ($isReleased)

            <div class="request-alert request-alert-error">
                This released request has an outstanding payment requirement.
                Administrative reconciliation is required.
            </div>

        @elseif ($isPending)

            <div class="request-alert request-alert-error">
                Payment can be recorded after this certificate request
                has been approved.
            </div>

        @else

            <div class="request-alert request-alert-error">
                Payment is still required before this certificate can be released.
            </div>

        @endif

        <div class="request-form-grid">

            <div class="request-field">
                <label>Required Amount</label>
                <p>{{ $formattedFee }}</p>
            </div>

            <div class="request-field">
                <label>Payment Status</label>
                <p>{{ $paymentStatus }}</p>
            </div>

        </div>

        @if ($certificateRequest->payments->isNotEmpty())

            <h4>Payment Records</h4>

            <div class="request-table-wrapper">

                <table class="request-table">

                    <thead>
                        <tr>
                            <th>OR Number</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Received By</th>
                            <th>Date Paid</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($certificateRequest->payments as $payment)

                            <tr>

                                <td>
                                    {{ $payment->or_number ?? 'N/A' }}
                                </td>

                                <td>
                                    ₱{{ number_format((float) $payment->amount, 2) }}
                                </td>

                                <td>
                                    {{ ucfirst(str_replace('_', ' ', $payment->payment_method ?? 'N/A')) }}
                                </td>

                                <td>
                                    {{ $payment->receiver?->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $payment->paid_at?->copy()->timezone('Asia/Manila')->format('M d, Y h:i A') ?? 'Not recorded' }}
                                </td>

                                <td>
                                    {{ ucfirst($payment->status) }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <p class="request-help">
                No payment records have been recorded for this request.
            </p>

        @endif

    </div>

    {{-- CERTIFICATE GENERATION AND ISSUANCE --}}
    <div class="request-form-section">

        <h3>Certificate Generation</h3>

        @if ($issuedCertificate)

            <div class="request-alert request-alert-success">

                <strong>Official certificate issued successfully.</strong>

                <br>

                Certificate Number:
                {{ $issuedCertificate->certificate_number }}

                <br>

                Date Issued:
                {{ $issuedCertificate->issued_at?->copy()->timezone('Asia/Manila')->format('F d, Y h:i A') ?? 'Not available' }}

                <br>

                Template Version:
                {{ $issuedCertificate->template_version }}

            </div>

            <div class="request-form-actions">

                <a href="{{ route('certificates.issued.download', $issuedCertificate) }}"
                   class="request-button request-button-primary">
                    Download PDF
                </a>

                <a href="{{ route('certificates.issued.index') }}"
                   class="request-button request-button-secondary">
                    View Certificate Registry
                </a>

            </div>

            <p class="request-help">
                The official certificate is stored in the system's private
                document storage. You can download another copy whenever
                needed through this page or the Certificate Registry.
            </p>

        @elseif ($canPreviewCertificate)

            <div class="request-alert request-alert-success">

                This request has been released and its payment requirements
                have been satisfied.

                The certificate is ready for preview, subject to the
                availability of an active certificate template.

            </div>

            <div class="request-form-actions">

                <a href="{{ route('certificates.preview', $certificateRequest) }}"
                   class="request-button request-button-primary">
                    Preview Certificate
                </a>

            </div>

        @elseif ($isReleased && $requiresReconciliation)

            <div class="request-alert request-alert-error">
                Certificate generation is unavailable because the required
                payment information must be reconciled first.
            </div>

        @elseif ($isReleased)

            <div class="request-alert request-alert-error">
                Certificate generation is currently unavailable.
                Please verify the request information and certificate template.
            </div>

        @elseif ($isRejected)

            <p class="request-help">
                This certificate request has been rejected.
                Official certificate generation is unavailable.
            </p>

        @else

            <p class="request-help">
                The certificate preview will become available after the request
                is approved, payment requirements are satisfied, and the request
                is released.
            </p>

        @endif

    </div>

    {{-- PROCESSING ACTIONS --}}
    <div class="request-form-section">

        <h3>Available Actions</h3>

        <div class="request-form-actions">

            {{-- PENDING: PROCESS REQUEST --}}
            @if ($isPending && ! $issuedCertificate)

                <a href="{{ route('certificates.edit', $certificateRequest) }}"
                   class="request-button request-button-primary">
                    Process Request
                </a>

            @endif

            {{-- APPROVED AND UNPAID: RECORD PAYMENT --}}
            @if ($canRecordPayment)

                <a href="{{ route('certificates.payment.create', $certificateRequest) }}"
                   class="request-button request-button-primary">
                    Record Payment
                </a>

            @endif

            {{-- APPROVED AND PAID OR FREE: PROCEED TO RELEASE --}}
            @if ($canRelease)

                <a href="{{ route('certificates.edit', $certificateRequest) }}"
                   class="request-button request-button-primary">
                    Proceed to Release
                </a>

            @endif

            {{-- APPROVED: EDIT BEFORE RELEASE --}}
            @if ($isApproved && ! $canRelease && ! $issuedCertificate)

                <a href="{{ route('certificates.edit', $certificateRequest) }}"
                   class="request-button request-button-secondary">
                    Edit Request
                </a>

            @endif

            {{-- ADMIN DELETE: ONLY WHEN NO PAYMENT OR ISSUANCE EXISTS --}}
            @if (
                auth()->user()->isAdmin()
                && $certificateRequest->payments->isEmpty()
                && ! $issuedCertificate
                && ! $isReleased
            )

                <form method="POST"
                      action="{{ route('certificates.destroy', $certificateRequest) }}"
                      onsubmit="return confirm('Are you sure you want to delete this certificate request?');">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="request-button request-button-secondary">
                        Delete Request
                    </button>

                </form>

            @endif

            <a href="{{ route('certificates.index') }}"
               class="request-button request-button-secondary">
                Back to List
            </a>

        </div>

    </div>

</section>

@endsection
