<?php

namespace App\Http\Controllers;

use App\Models\CertificateRequest;
use App\Models\Payment;
use App\Models\StaffLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(
        CertificateRequest $certificate_request
    ): View {
        $certificate_request->load([
            'resident',
            'certificateType',
            'payments',
        ]);

        abort_unless(
            $certificate_request->status === 'approved',
            422,
            'Only approved certificate requests can receive payment.'
        );

        $requiredFee = $certificate_request->required_fee;

        abort_if(
            $requiredFee === null,
            422,
            'The required fee is missing. This request requires reconciliation.'
        );

        abort_if(
            (float) $requiredFee <= 0,
            422,
            'This certificate does not require payment.'
        );

        abort_if(
            $certificate_request->issuedCertificate()->exists(),
            422,
            'This certificate has already been issued.'
        );

        abort_if(
            $certificate_request->payments()
                ->where('status', 'paid')
                ->exists(),
            422,
            'This certificate request has already been paid.'
        );

        return view('certificates.requests.payment', [
            'certificateRequest' => $certificate_request,
            'payment' => new Payment(),
            'requiredFee' => $requiredFee,
        ]);
    }

    public function store(
        Request $request,
        CertificateRequest $certificate_request
    ): RedirectResponse {
        $data = $request->validate([
            'or_number' => [
                'required',
                'string',
                'max:40',
                'unique:payments,or_number',
            ],

            'payment_method' => [
                'required',
                Rule::in([
                    'cash',
                    'bank_transfer',
                    'other',
                ]),
            ],

            'amount' => [
                'missing',
            ],

            'required_fee' => [
                'missing',
            ],
        ], [
            'amount.missing' =>
                'The payment amount is determined automatically.',

            'required_fee.missing' =>
                'The required fee cannot be submitted manually.',
        ]);

        DB::transaction(function () use (
            $request,
            $certificate_request,
            $data
        ): void {
            $certificateRequest = CertificateRequest::query()
                ->lockForUpdate()
                ->findOrFail($certificate_request->id);

            abort_unless(
                $certificateRequest->status === 'approved',
                422,
                'Only approved requests can receive payment.'
            );

            $amount = $certificateRequest->required_fee;

            abort_if(
                $amount === null,
                422,
                'The required fee is missing. This request requires reconciliation.'
            );

            abort_if(
                (float) $amount <= 0,
                422,
                'This certificate does not require payment.'
            );

            abort_if(
                $certificateRequest->issuedCertificate()->exists(),
                422,
                'This certificate has already been issued.'
            );

            $alreadyPaid = $certificateRequest->payments()
                ->where('status', 'paid')
                ->exists();

            abort_if(
                $alreadyPaid,
                422,
                'This certificate request has already been paid.'
            );

            $payment = Payment::query()->create([
                'certificate_request_id' => $certificateRequest->id,
                'received_by' => $request->user()->getKey(),
                'or_number' => $data['or_number'],
                'amount' => $amount,
                'status' => 'paid',
                'payment_method' => $data['payment_method'],
                'paid_at' => now(),
            ]);

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'certificate_payment.received',
                'subject_type' => Payment::class,
                'subject_id' => $payment->getKey(),
                'description' =>
                    "Received payment for certificate request "
                    ."{$certificateRequest->control_number}. "
                    ."OR Number: {$payment->or_number}.",
            ]);
        }, 3);

        return to_route(
            'certificates.show',
            $certificate_request
        )->with(
            'success',
            'Payment recorded successfully. The certificate can now be released.'
        );
    }
}
