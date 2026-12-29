
@extends('layouts.app')

@section('title', 'Process Certificate Request | Barangay Bahaghari')
@section('page-title', 'Process Certificate Request')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/certificate-requests.css') }}">

    <style>
        .workflow-notice {
            padding: 15px 18px;
            margin-bottom: 20px;
            border: 1px solid #d8e5dc;
            border-left: 4px solid #548766;
            background: #f3f8f4;
            color: #365541;
            font-size: 13px;
            line-height: 1.6;
        }

        .workflow-notice.warning {
            background: #fff8e9;
            border-color: #e8cf98;
            border-left-color: #c18b27;
            color: #785714;
        }

        .workflow-payment {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding: 16px;
            margin-bottom: 20px;
            border: 1px solid #dce7df;
            background: #fff;
        }

        .workflow-payment strong {
            display: block;
            margin-bottom: 5px;
            color: #294b36;
        }

        .workflow-payment p {
            margin: 0;
            color: #6b7c70;
            font-size: 13px;
        }

        .workflow-readonly {
            padding: 12px 14px;
            background: #f4f6f4;
            border: 1px solid #dfe6e0;
            border-radius: 7px;
            color: #344b3d;
            font-size: 14px;
        }

        .workflow-readonly small {
            display: block;
            margin-top: 5px;
            color: #77857a;
        }

        .workflow-badge {
            display: inline-block;
            padding: 5px 10px;
            border: 1px solid #d6e3d9;
            background: #edf6ef;
            color: #276747;
            font-size: 12px;
            font-weight: 700;
        }

        .workflow-badge.unpaid {
            border-color: #e8cf98;
            background: #fff8e9;
            color: #87621c;
        }

        @media (max-width: 600px) {
            .workflow-payment {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
@endpush

@section('content')

    @php
        $requiredFee = $certificateRequest->required_fee;

        $hasPaidPayment = $certificateRequest->payments->contains(
            fn ($payment) =>
                $requiredFee !== null
                && $payment->status === 'paid'
                && (float) $payment->amount >= (float) $requiredFee
        );

        $isPaid = $requiredFee !== null && ((float) $requiredFee <= 0 || $hasPaidPayment);
        $hasAnyPaidPayment = $certificateRequest->payments->contains('status', 'paid');

        $hasPaymentHistory = $certificateRequest->payments->isNotEmpty();

        $isPending = $certificateRequest->status === 'pending';
        $isApproved = $certificateRequest->status === 'approved';
    @endphp

    <section class="request-heading">
        <div>
            <p class="request-eyebrow">Application Processing</p>

            <h2>{{ $certificateRequest->control_number }}</h2>

            <p class="request-subtitle">
                Review the application and update its processing status.
            </p>
        </div>

        <a href="{{ route('certificates.show', $certificateRequest) }}"
           class="request-button request-button-secondary">
            Back to Details
        </a>
    </section>

    @if ($errors->any())
        <div class="request-alert request-alert-error" role="alert">
            <strong>Please correct the following errors:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PAYMENT STATUS --}}

    @if ($isApproved)

        <section class="workflow-payment">

            <div>
                <strong>Certificate Payment Status</strong>

                <p>
                    Required fee:
                    {{ $requiredFee === null ? 'Unavailable' : '₱'.number_format((float) $requiredFee, 2) }}
                </p>

                <p>
                    @if ($requiredFee === null)
                        The stored fee is missing. Reconciliation is required.
                    @elseif ($hasAnyPaidPayment && ! $isPaid)
                        Existing payment is insufficient. Reconciliation is required.
                    @elseif ($isPaid && $requiredFee > 0)
                        Payment has been completed.
                    @elseif ($requiredFee <= 0)
                        This certificate does not require payment.
                    @else
                        Payment must be recorded before release.
                    @endif
                </p>
            </div>

            <div>
                @if ($isPaid)
                    <span class="workflow-badge">
                        {{ $requiredFee > 0 ? 'PAID' : 'NO FEE REQUIRED' }}
                    </span>
                @else
                    <span class="workflow-badge unpaid">
                        {{ $requiredFee === null || $hasAnyPaidPayment ? 'RECONCILIATION REQUIRED' : 'UNPAID' }}
                    </span>
                @endif
            </div>

            @if (! $isPaid && $requiredFee !== null && ! $hasAnyPaidPayment)

                <a href="{{ route('certificates.payment.create', $certificateRequest) }}"
                   class="request-button request-button-primary">
                    Record Payment
                </a>

            @endif

        </section>

    @endif

    @if ($hasPaymentHistory)
        <div class="workflow-notice">
            A payment record already exists. Resident and certificate type
            information can no longer be changed.
        </div>
    @endif

    @if ($isApproved && ! $isPaid)
        <div class="workflow-notice warning">
            This saved request is not eligible for release. Resolve the payment or fee issue before releasing it.
        </div>
    @endif

    <form method="POST"
          action="{{ route('certificates.update', $certificateRequest) }}"
          class="request-form">

        @csrf
        @method('PUT')

        {{-- REQUEST INFORMATION --}}

        <div class="request-form-section">

            <h3>Request Information</h3>

            <div class="request-form-grid">

                <label class="request-field-wide">
                    Resident

                    @if ($hasPaymentHistory)

                        <div class="workflow-readonly">
                            {{ $certificateRequest->resident->last_name }},
                            {{ $certificateRequest->resident->first_name }}
                            {{ $certificateRequest->resident->middle_name }}
                            ({{ $certificateRequest->resident->resident_code }})
                            <small>Locked because a payment record exists.</small>
                        </div>

                        <input type="hidden"
                               name="resident_id"
                               value="{{ $certificateRequest->resident_id }}">

                    @else

                        <select name="resident_id" required>
                            @foreach ($residents as $resident)
                                <option
                                    value="{{ $resident->id }}"
                                    @selected(old('resident_id', $certificateRequest->resident_id) == $resident->id)>

                                    {{ $resident->last_name }},
                                    {{ $resident->first_name }}
                                    {{ $resident->middle_name }}
                                    ({{ $resident->resident_code }})

                                </option>
                            @endforeach
                        </select>

                    @endif

                    @error('resident_id')
                        <span class="request-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="request-field-wide">
                    Certificate Type

                    @if ($hasPaymentHistory)

                        <div class="workflow-readonly">
                            {{ $certificateRequest->certificateType->name }}
                            — {{ $requiredFee === null ? 'Fee unavailable' : '₱'.number_format((float) $requiredFee, 2) }}
                            <small>Locked because a payment record exists.</small>
                        </div>

                        <input type="hidden"
                               name="certificate_type_id"
                               value="{{ $certificateRequest->certificate_type_id }}">

                    @else

                        <select name="certificate_type_id" id="certificate-type" required>
                            @foreach ($certificateTypes as $type)
                                <option
                                    value="{{ $type->id }}"
                                    data-fee="{{ $type->id == $certificateRequest->certificate_type_id ? $requiredFee : $type->fee }}"
                                    @selected(old('certificate_type_id', $certificateRequest->certificate_type_id) == $type->id)>

                                    {{ $type->name }}
                                    — {{ $type->id == $certificateRequest->certificate_type_id
                                        ? ($requiredFee === null ? 'Fee unavailable' : '₱'.number_format((float) $requiredFee, 2))
                                        : '₱'.number_format((float) $type->fee, 2) }}
                                    {{ ! $type->is_active ? '(Inactive — existing type)' : '' }}

                                </option>
                            @endforeach
                        </select>

                    @endif

                    <small class="request-help" id="selected-fee" aria-live="polite">
                        Applicable fee: {{ $requiredFee === null ? 'Unavailable' : '₱'.number_format((float) $requiredFee, 2) }}
                    </small>
                    <small class="request-help" id="release-guidance" aria-live="polite"></small>

                    @error('certificate_type_id')
                        <span class="request-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="request-field-wide">
                    Purpose of Request

                    <textarea
                        name="purpose"
                        rows="4"
                        maxlength="2000"
                        required>{{ old('purpose', $certificateRequest->purpose) }}</textarea>

                    @error('purpose')
                        <span class="request-field-error">{{ $message }}</span>
                    @enderror
                </label>

            </div>

        </div>

        {{-- PROCESSING --}}

        <div class="request-form-section">

            <h3>Request Processing</h3>

            <div class="request-form-grid">

                <label class="request-field-wide">
                    Update Request Status

                    <select name="status" id="request-status" required>

                        @if ($isPending)

                            <option value="pending"
                                @selected(old('status', 'pending') === 'pending')>
                                Pending
                            </option>

                            <option value="approved"
                                @selected(old('status') === 'approved')>
                                Approve Request
                            </option>

                            <option value="rejected"
                                @selected(old('status') === 'rejected')>
                                Reject Request
                            </option>

                        @elseif ($isApproved)

                            <option value="approved"
                                @selected(old('status', 'approved') === 'approved')>
                                Approved
                            </option>

                            <option value="released" id="release-option"
                                @disabled(! $isPaid)
                                @selected($isPaid && old('status') === 'released')>
                                Mark as Released
                            </option>

                        @endif

                    </select>

                    @error('status')
                        <span class="request-field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="request-field-wide">
                    Processing Remarks

                    <textarea
                        name="remarks"
                        id="request-remarks"
                        rows="4"
                        maxlength="2000"
                        placeholder="Enter processing notes or reason for rejection">{{ old('remarks', $certificateRequest->remarks) }}</textarea>

                    @error('remarks')
                        <span class="request-field-error">{{ $message }}</span>
                    @enderror
                </label>

            </div>

            <p class="request-help">
                Rejected requests require a reason. Approved requests
                require full payment before release, unless the certificate
                is free of charge.
            </p>

        </div>

        {{-- ACTIONS --}}

        <div class="request-form-actions">

            <a href="{{ route('certificates.show', $certificateRequest) }}"
               class="request-button request-button-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="request-button request-button-primary">
                Save Processing Changes
            </button>

        </div>

    </form>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const status = document.getElementById('request-status');
    const remarks = document.getElementById('request-remarks');

    if (!status || !remarks) {
        return;
    }

    function updateRemarksRequirement() {
        remarks.required = status.value === 'rejected';
    }

    status.addEventListener('change', updateRemarksRequirement);

    updateRemarksRequirement();

    const type = document.getElementById('certificate-type');
    const feeLabel = document.getElementById('selected-fee');
    const guidance = document.getElementById('release-guidance');
    const release = document.getElementById('release-option');
    const originalType = @json((string) $certificateRequest->certificate_type_id);
    const originalFee = @json($requiredFee);
    const originalPaid = @json($isPaid);
    const money = new Intl.NumberFormat('en-PH', {
        style: 'currency', currency: 'PHP'
    });

    function updateFeeAndRelease() {
        const sameType = !type || type.value === originalType;
        const raw = sameType ? originalFee : type.selectedOptions[0]?.dataset.fee;
        const fee = raw === null || raw === undefined || raw === '' ? null : Number(raw);
        const valid = fee !== null && Number.isFinite(fee) && fee >= 0;
        const eligible = valid && (sameType ? originalPaid : fee === 0);
        if (feeLabel) {
            feeLabel.textContent = 'Applicable fee: ' + (valid ? money.format(fee) : 'Unavailable');
        }
        if (guidance) {
            guidance.textContent = !valid ? 'Fee reconciliation required.'
                : !sameType ? 'Save the new type before recording payment, if required.' : '';
        }
        if (release) {
            release.disabled = !eligible;
            if (!eligible && status.value === 'released') status.value = 'approved';
        }
        updateRemarksRequirement();
    }
    if (type) type.addEventListener('change', updateFeeAndRelease);
    updateFeeAndRelease();
});
</script>
@endpush
