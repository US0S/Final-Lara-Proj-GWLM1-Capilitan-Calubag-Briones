<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCertificateRequest;
use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CertificateRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => [
                'nullable',
                'in:pending,approved,rejected,released',
            ],
        ]);

        $certificateRequests = CertificateRequest::query()
            ->with([
                'resident',
                'certificateType',
                'processor',
                'payments',
                'issuedCertificate',
            ])
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search) {
                    $query->where(function (Builder $subQuery) use ($search) {
                        $subQuery
                            ->where('control_number', 'like', "%{$search}%")
                            ->orWhere('purpose', 'like', "%{$search}%")
                            ->orWhereHas('resident', function (Builder $residentQuery) use ($search) {
                                $residentQuery
                                    ->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('resident_code', 'like', "%{$search}%");
                            })
                            ->orWhereHas('certificateType', function (Builder $typeQuery) use ($search) {
                                $typeQuery
                                    ->where('name', 'like', "%{$search}%")
                                    ->orWhere('code', 'like', "%{$search}%");
                            });
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) =>
                    $query->where('status', $status)
            )
            ->orderByDesc('requested_at')
            ->paginate(15)
            ->withQueryString();

        return view('certificates.requests.index', compact(
            'certificateRequests',
            'filters'
        ));
    }

    public function create(): View
    {
        return view('certificates.requests.create', [
            'certificateRequest' => new CertificateRequest(),
            'residents' => Resident::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'certificateTypes' => CertificateType::query()
                ->where('is_active', true)
                ->whereHas('templateSetting', fn (Builder $template) =>
                    $template->where('is_active', true)
                )
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(
        SaveCertificateRequest $request
    ): RedirectResponse {
        $certificateRequest = DB::transaction(function () use ($request) {
            $certificateType = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail(
                    $request->validated('certificate_type_id')
                );

            abort_unless(
                $certificateType->is_active
                && $certificateType->templateSetting()
                    ->where('is_active', true)
                    ->exists(),
                422,
                'The selected certificate type is inactive or has no active published template.'
            );

            $year = now()->year;
            $prefix = "CERT-{$year}-";

            $lastNumber = CertificateRequest::query()
                ->where('control_number', 'like', "{$prefix}%")
                ->orderByDesc('id')
                ->lockForUpdate()
                ->value('control_number');

            $nextNumber = $lastNumber
                ? ((int) substr($lastNumber, strlen($prefix))) + 1
                : 1;

            $controlNumber = sprintf(
                'CERT-%d-%04d',
                $year,
                $nextNumber
            );

            $certificateRequest = CertificateRequest::query()->create([
                'control_number' => $controlNumber,
                'resident_id' => $request->validated('resident_id'),
                'certificate_type_id' => $certificateType->id,
                'required_fee' => $certificateType->fee,
                'purpose' => $request->validated('purpose'),
                'status' => 'pending',
                'requested_at' => now(),
            ]);

            $this->logAction(
                $request,
                'created',
                $certificateRequest
            );

            return $certificateRequest;
        });

        return to_route('certificates.index')
            ->with(
                'success',
                "Certificate request {$certificateRequest->control_number} created successfully."
            );
    }

    public function show(
        CertificateRequest $certificate_request
    ): View {
        $certificate_request->load([
            'resident',
            'certificateType',
            'processor',
            'payments.receiver',
            'issuedCertificate',
        ]);

        $requiredFee = $certificate_request->required_fee;

        $isPaid = $requiredFee !== null
            && (
                (float) $requiredFee <= 0
                || $certificate_request->payments->contains(
                    fn (Payment $payment) =>
                        $payment->status === 'paid'
                        && (float) $payment->amount >= (float) $requiredFee
                )
            );

        $issuedCertificate = $certificate_request->issuedCertificate;

        $canPreviewCertificate =
            $certificate_request->status === 'released'
            && $isPaid
            && ! $issuedCertificate;

        return view('certificates.requests.show', [
            'certificateRequest' => $certificate_request,
            'requiredFee' => $requiredFee,
            'isPaid' => $isPaid,
            'issuedCertificate' => $issuedCertificate,
            'canPreviewCertificate' => $canPreviewCertificate,
        ]);
    }

    public function edit(
        CertificateRequest $certificate_request
    ): View {
        abort_unless(
            in_array(
                $certificate_request->status,
                ['pending', 'approved'],
                true
            ),
            403,
            'This certificate request can no longer be edited.'
        );

        $certificate_request->load([
            'resident',
            'certificateType',
            'payments',
        ]);

        return view('certificates.requests.edit', [
            'certificateRequest' => $certificate_request,

            'residents' => Resident::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),

            'certificateTypes' => CertificateType::query()
                ->where(function (Builder $query) use ($certificate_request) {
                    $query->where(function (Builder $available) {
                        $available->where('is_active', true)
                            ->whereHas('templateSetting', function (Builder $template) {
                                $template->where('is_active', true);
                            });
                    })
                        ->orWhere(
                            'id',
                            $certificate_request->certificate_type_id
                        );
                })
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(
        SaveCertificateRequest $request,
        CertificateRequest $certificate_request
    ): RedirectResponse {
        DB::transaction(function () use (
            $request,
            $certificate_request
        ): void {
            $lockedRequest = CertificateRequest::query()
                ->lockForUpdate()
                ->findOrFail($certificate_request->getKey());

            abort_unless(
                in_array(
                    $lockedRequest->status,
                    ['pending', 'approved'],
                    true
                ),
                403,
                'This certificate request can no longer be edited.'
            );

            abort_if(
                $lockedRequest->issuedCertificate()->exists(),
                403,
                'An issued certificate request cannot be modified.'
            );

            $newStatus = $request->validated('status');

            $allowedTransitions = [
                'pending' => ['pending', 'approved', 'rejected'],
                'approved' => ['approved', 'released'],
            ];

            abort_unless(
                in_array(
                    $newStatus,
                    $allowedTransitions[$lockedRequest->status] ?? [],
                    true
                ),
                422,
                'This certificate request cannot transition to the selected status.'
            );

            $newCertificateType = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail(
                    $request->validated('certificate_type_id')
                );

            $typeChanged =
                (int) $lockedRequest->certificate_type_id
                !== (int) $newCertificateType->id;

            $residentChanged =
                (int) $lockedRequest->resident_id
                !== (int) $request->validated('resident_id');

            $hasPaymentHistory = $lockedRequest->payments()->exists();

            if ($hasPaymentHistory) {
                abort_if(
                    $typeChanged,
                    422,
                    'The certificate type cannot be changed after a payment has been recorded.'
                );

                abort_if(
                    $residentChanged,
                    422,
                    'The resident cannot be changed after a payment has been recorded.'
                );
            }

            if ($typeChanged) {
                abort_unless(
                    $newCertificateType->is_active
                    && $newCertificateType->templateSetting()
                        ->where('is_active', true)
                        ->exists(),
                    422,
                    'The selected certificate type is inactive or has no active published template.'
                );
            }

            $requiredFee = $typeChanged
                ? $newCertificateType->fee
                : $lockedRequest->required_fee;

            abort_if(
                $requiredFee === null,
                422,
                'The required fee is missing. This request requires reconciliation.'
            );

            $isPaid = (float) $requiredFee <= 0
                || $lockedRequest->payments()
                    ->where('status', 'paid')
                    ->where('amount', '>=', $requiredFee)
                    ->exists();

            if ($newStatus === 'released') {
                abort_unless(
                    $isPaid,
                    422,
                    'Payment must be completed before this certificate can be released.'
                );
            }

            $data = [
                'resident_id' => $request->validated('resident_id'),
                'certificate_type_id' => $newCertificateType->id,
                'required_fee' => $requiredFee,
                'purpose' => $request->validated('purpose'),
                'status' => $newStatus,
                'remarks' => $request->validated('remarks'),
            ];

            if (
                in_array($newStatus, ['approved', 'rejected'], true)
                && $lockedRequest->processed_at === null
            ) {
                $data['processed_by'] = $request->user()->getKey();
                $data['processed_at'] = now();
            }

            if (
                $newStatus === 'released'
                && $lockedRequest->released_at === null
            ) {
                $data['released_at'] = now();
            }

            $lockedRequest->update($data);

            $this->logAction(
                $request,
                'updated',
                $lockedRequest
            );
        }, 3);

        return to_route(
            'certificates.show',
            $certificate_request
        )->with(
            'success',
            'Certificate request updated successfully.'
        );
    }

    public function destroy(
        Request $request,
        CertificateRequest $certificate_request
    ): RedirectResponse {
        abort_unless($request->user()?->isAdmin(), 403);

        $deleted = DB::transaction(function () use (
            $request,
            $certificate_request
        ): bool {
            $lockedRequest = CertificateRequest::query()
                ->lockForUpdate()
                ->findOrFail($certificate_request->getKey());

            if (
                $lockedRequest->payments()->exists()
                || $lockedRequest->issuedCertificate()->exists()
            ) {
                return false;
            }

            $id = $lockedRequest->getKey();
            $controlNumber = $lockedRequest->control_number;

            $lockedRequest->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'certificate_request.deleted',
                'subject_type' => CertificateRequest::class,
                'subject_id' => $id,
                'description' => "Deleted certificate request {$controlNumber}.",
            ]);

            return true;
        });

        if (! $deleted) {
            return to_route('certificates.index')
                ->with(
                    'error',
                    'This request has payment or issued certificate records and cannot be deleted.'
                );
        }

        return to_route('certificates.index')
            ->with('success', 'Certificate request deleted successfully.');
    }

    private function logAction(
        Request $request,
        string $action,
        CertificateRequest $certificateRequest
    ): void {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "certificate_request.{$action}",
            'subject_type' => CertificateRequest::class,
            'subject_id' => $certificateRequest->getKey(),
            'description' => ucfirst($action)
                ." certificate request {$certificateRequest->control_number}.",
        ]);
    }
}
