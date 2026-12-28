
@extends('layouts.app')

@section('title', 'Record Payment | Barangay Bahaghari')
@section('page-title', 'Record Certificate Payment')

@push('styles')
<style>
    .certificate-payment-page {
        max-width: 850px;
        margin: 0 auto;
    }

    .payment-heading {
        margin-bottom: 24px;
    }

    .payment-heading h2 {
        margin: 0 0 8px;
        font-size: 25px;
        color: #183b30;
    }

    .payment-heading p {
        color: #718078;
        margin: 0;
    }

    .payment-card {
        background: #fff;
        border: 1px solid #e1eae4;
        border-radius: 14px;
        padding: 26px;
        margin-bottom: 20px;
        box-shadow: 0 4px 14px rgba(20, 55, 39, .04);
    }

    .payment-card h3 {
        margin: 0 0 20px;
        color: #214b38;
        font-size: 17px;
    }

    .payment-details {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .payment-detail span {
        display: block;
        font-size: 12px;
        color: #78877e;
        margin-bottom: 6px;
    }

    .payment-detail strong {
        display: block;
        color: #263d32;
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    .payment-amount {
        background: #edf6ef;
        border: 1px solid #d7e9da;
        border-radius: 10px;
        padding: 18px;
        margin-top: 22px;
    }

    .payment-amount span {
        color: #52705b;
        font-size: 13px;
    }

    .payment-amount strong {
        display: block;
        font-size: 30px;
        color: #21643d;
        margin-top: 5px;
    }

    .payment-amount small {
        display: block;
        color: #52705b;
        font-size: 12px;
        line-height: 1.6;
        margin-top: 8px;
    }

    .payment-form-group {
        margin-bottom: 19px;
    }

    .payment-form-group label {
        display: block;
        font-weight: 600;
        font-size: 13px;
        color: #344b3d;
        margin-bottom: 8px;
    }

    .payment-form-group input,
    .payment-form-group select {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid #d5e0d8;
        border-radius: 8px;
        background: #fff;
        font: inherit;
        color: #263d32;
        box-sizing: border-box;
    }

    .payment-form-group input:focus,
    .payment-form-group select:focus {
        outline: 2px solid #a5cfaf;
        border-color: #43865a;
    }

    .payment-note {
        background: #f5f8f5;
        border-left: 4px solid #6b9c75;
        padding: 13px 15px;
        color: #53685a;
        font-size: 13px;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .payment-error {
        color: #b42318;
        font-size: 12px;
        margin-top: 5px;
    }

    .payment-alert {
        background: #fff1f0;
        border: 1px solid #f1c6c2;
        color: #a52a20;
        border-radius: 8px;
        padding: 13px 16px;
        margin-bottom: 18px;
    }

    .payment-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .payment-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        padding: 11px 20px;
        border-radius: 8px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
    }

    .payment-button-primary {
        background: #276747;
        color: #fff;
    }

    .payment-button-primary:hover {
        background: #1d5237;
    }

    .payment-button-secondary {
        background: #eef2ef;
        color: #405448;
    }

    @media (max-width: 600px) {
        .payment-card {
            padding: 18px;
        }

        .payment-details {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .payment-actions {
            flex-direction: column-reverse;
        }

        .payment-button {
            width: 100%;
            box-sizing: border-box;
        }
    }
</style>
@endpush

@section('content')

@php
    $requiredFee = $certificateRequest->required_fee;

    $hasMissingFee = $requiredFee === null;

    $hasPaidPayment = $certificateRequest->payments->contains(
        fn ($payment) => $payment->status === 'paid'
    );

    $canRecordPayment =
        $certificateRequest->status === 'approved'
        && ! $hasMissingFee
        && (float) $requiredFee > 0
        && ! $hasPaidPayment
        && ! $certificateRequest->issuedCertificate;

    $formattedFee = $hasMissingFee
        ? 'Not recorded'
        : '₱'.number_format((float) $requiredFee, 2);
@endphp

<div class="certificate-payment-page">

    <div class="payment-heading">

        <h2>Record Certificate Payment</h2>

        <p>
            Record the payment received for an approved certificate request.
        </p>

    </div>

    @if ($errors->any())

        <div class="payment-alert" role="alert">

            <strong>Please correct the following:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif

    <section class="payment-card">

        <h3>Certificate Request Information</h3>

        <div class="payment-details">

            <div class="payment-detail">

                <span>Control Number</span>

                <strong>
                    {{ $certificateRequest->control_number }}
                </strong>

            </div>

            <div class="payment-detail">

                <span>Request Status</span>

                <strong>
                    {{ ucfirst($certificateRequest->status) }}
                </strong>

            </div>

            <div class="payment-detail">

                <span>Resident Name</span>

                <strong>
                    {{ $certificateRequest->resident->first_name }}
                    {{ $certificateRequest->resident->last_name }}
                </strong>

            </div>

            <div class="payment-detail">

                <span>Certificate Type</span>

                <strong>
                    {{ $certificateRequest->certificateType->name }}
                </strong>

            </div>

            <div class="payment-detail">

                <span>Request Date</span>

                <strong>
                    {{ $certificateRequest->requested_at?->copy()->timezone('Asia/Manila')->format('F d, Y') ?? 'N/A' }}
                </strong>

            </div>

            <div class="payment-detail">

                <span>Purpose</span>

                <strong>
                    {{ $certificateRequest->purpose }}
                </strong>

            </div>

        </div>

        <div class="payment-amount">

            <span>Required Certificate Fee</span>

            <strong>
                {{ $formattedFee }}
            </strong>

            <small>
                This is the stored fee applicable to this certificate
                request. Subsequent changes to the certificate type's
                registered fee do not automatically change this amount.
            </small>

        </div>

    </section>

    <section class="payment-card">

        <h3>Payment Information</h3>

        @if (! $canRecordPayment)

            <div class="payment-alert" role="alert">

                <strong>Payment Recording Unavailable</strong>

                <p>
                    @if ($hasMissingFee)

                        The required fee is missing. This request
                        requires administrative reconciliation.

                    @elseif ($certificateRequest->issuedCertificate)

                        An official certificate has already been issued
                        for this request.

                    @elseif ($certificateRequest->status !== 'approved')

                        Only approved certificate requests can receive
                        payment.

                    @elseif ((float) $requiredFee <= 0)

                        This certificate is free of charge and does not
                        require payment.

                    @elseif ($hasPaidPayment)

                        A paid payment record already exists for this
                        request. Duplicate payments are not permitted.
                        If the recorded payment is insufficient,
                        administrative reconciliation is required.

                    @else

                        Payment cannot currently be recorded for this
                        certificate request.

                    @endif
                </p>

            </div>

            <div class="payment-actions">

                <a
                    href="{{ route('certificates.show', $certificateRequest) }}"
                    class="payment-button payment-button-secondary"
                >
                    Back to Request Details
                </a>

            </div>

        @else

            <div class="payment-note">

                Enter the official receipt number and select the
                payment method.

                The system will automatically record the stored
                required fee of <strong>{{ $formattedFee }}</strong>.

                The payment amount cannot be manually changed.

                Only record payment after the full required amount
                has actually been received.

            </div>

            <form
                method="POST"
                action="{{ route('certificates.payment.store', $certificateRequest) }}"
                onsubmit="return confirm('Confirm that the full required payment has actually been received and the OR number is correct?')"
            >

                @csrf

                <div class="payment-form-group">

                    <label for="or_number">
                        Official Receipt Number *
                    </label>

                    <input
                        type="text"
                        id="or_number"
                        name="or_number"
                        value="{{ old('or_number') }}"
                        maxlength="40"
                        placeholder="Enter official receipt number"
                        required
                    >

                    @error('or_number')
                        <p class="payment-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>

                <div class="payment-form-group">

                    <label for="payment_method">
                        Payment Method *
                    </label>

                    <select
                        id="payment_method"
                        name="payment_method"
                        required
                    >

                        <option value="">
                            Select payment method
                        </option>

                        <option value="cash"
                            @selected(old('payment_method') === 'cash')>
                            Cash
                        </option>

                        <option value="bank_transfer"
                            @selected(old('payment_method') === 'bank_transfer')>
                            Bank Transfer
                        </option>

                        <option value="other"
                            @selected(old('payment_method') === 'other')>
                            Other
                        </option>

                    </select>

                    @error('payment_method')
                        <p class="payment-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>

                <div class="payment-actions">

                    <a
                        href="{{ route('certificates.show', $certificateRequest) }}"
                        class="payment-button payment-button-secondary"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="payment-button payment-button-primary"
                    >
                        Confirm and Record Payment
                    </button>

                </div>

            </form>

        @endif

    </section>

</div>

@endsection
