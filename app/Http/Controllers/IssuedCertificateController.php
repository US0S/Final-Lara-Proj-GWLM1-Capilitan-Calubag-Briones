<?php

namespace App\Http\Controllers;

use App\Models\CertificatePrintLog;
use App\Models\CertificateRequest;
use App\Models\IssuedCertificate;
use App\Models\StaffLog;
use App\Services\CertificateDocumentService;
use App\Services\CertificateGenerationService;
use App\Services\CertificatePlaceholderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IssuedCertificateController extends Controller
{
    /**
     * Verify that the authenticated user is authorized staff.
     */
    private function authorizeStaff(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active,
            403,
            'Your account is inactive or unauthorized.'
        );

        abort_unless(
            in_array($user->role, ['admin', 'staff'], true),
            403,
            'You are not authorized to manage issued certificates.'
        );
    }

    /**
     * Display the searchable issued certificate registry.
     */
    public function index(Request $request): View
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $search = trim($validated['search'] ?? '');

        $certificates = IssuedCertificate::query()
            ->with([
                'resident',
                'certificateType',
                'issuer',
                'certificateRequest',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {

                    $subQuery
                        ->where(
                            'certificate_number',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'template_code',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'resident',
                            function ($residentQuery) use ($search) {
                                $residentQuery
                                    ->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('middle_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('resident_code', 'like', "%{$search}%");
                            }
                        )
                        ->orWhereHas(
                            'certificateType',
                            function ($typeQuery) use ($search) {
                                $typeQuery->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                );
                            }
                        );
                });
            })
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString();

        $totalCertificates = IssuedCertificate::count();

        return view(
            'certificates.issued.index',
            compact(
                'certificates',
                'search',
                'totalCertificates'
            )
        );
    }

    /**
     * Display a certificate preview without issuing it.
     */
    public function preview(
        Request $request,
        CertificateRequest $certificate_request
    ): View|RedirectResponse {
        $this->authorizeStaff($request);

        $certificateRequest = $certificate_request->load([
            'resident.household.purok',
            'certificateType.templateSetting',
            'payments',
            'issuedCertificate',
        ]);

        abort_unless(
            $certificateRequest->status === 'released',
            403,
            'Only released requests can be previewed for official issuance.'
        );

        if ($certificateRequest->issuedCertificate) {
            return to_route(
                'certificates.show',
                $certificateRequest
            )->with(
                'success',
                'This request already has an issued certificate. Download the existing PDF from the request details.'
            );
        }

        $type = $certificateRequest->certificateType;

        $requiredFee = $certificateRequest->required_fee;

        abort_if(
            $requiredFee === null,
            422,
            'The required fee is missing. This request requires reconciliation.'
        );

        if ($requiredFee > 0) {
            $isPaid = $certificateRequest->payments()
                ->where('status', 'paid')
                ->where('amount', '>=', $requiredFee)
                ->exists();

            abort_unless(
                $isPaid,
                403,
                'The full certificate fee must be paid before issuance.'
            );
        }

        $template = $type->templateSetting;

        abort_unless(
            $template && $template->is_active,
            404,
            'No active certificate template is available.'
        );

        $resident = $certificateRequest->resident;
        $household = $resident->household;
        $purok = $household?->purok;

        $residentName = trim(implode(' ', array_filter([
            $resident->first_name,
            $resident->middle_name,
            $resident->last_name,
            $resident->suffix,
        ])));

        $address = implode(', ', array_filter([
            $household?->house_number,
            $household?->street,
            $purok?->name,
            $purok?->sitio,
            $template->barangay_name,
            $template->municipality,
            $template->province,
        ]));

        $previewData = [
            'resident_name' => $residentName,
            'resident_code' => $resident->resident_code,

            'first_name' => $resident->first_name,
            'middle_name' => $resident->middle_name,
            'last_name' => $resident->last_name,
            'suffix' => $resident->suffix,

            'birth_date' => $resident->birth_date
                ? Carbon::parse($resident->birth_date)->format('F d, Y')
                : '',

            'birthplace' => $resident->birthplace,
            'citizenship' => $resident->citizenship,
            'civil_status' => $resident->civil_status,
            'sex' => $resident->sex,
            'occupation' => $resident->occupation,

            'address' => $address,
            'household_code' => $household?->household_code,
            'purok' => $purok?->name,

            'barangay_name' => $template->barangay_name,
            'municipality' => $template->municipality,
            'province' => $template->province,

            'purpose' => $certificateRequest->purpose,
            'control_number' => $certificateRequest->control_number,

            'certificate_type' => $type->name,
            'certificate_code' => $type->code,

            'issued_at' => now()->format('F d, Y'),
            'issued_at_iso' => now()->toISOString(),
        ];

        $editableFields = $template->editable_fields ?? [];

        $customFields = old('custom_fields', []);

        $customFields = is_array($customFields)
            ? array_filter(
                array_intersect_key(
                    $customFields,
                    array_flip($editableFields)
                ),
                fn ($value, $field) => ! app(CertificatePlaceholderService::class)
                    ->isProtected($field)
                    && (is_scalar($value) || $value === null),
                ARRAY_FILTER_USE_BOTH
            )
            : [];

        $data = array_merge(
            $previewData,
            $customFields
        );

        // Safely replace template placeholders.
        $previewBody = preg_replace_callback(
            '/{{\s*([a-zA-Z0-9_]+)\s*}}/',
            function (array $matches) use ($data): string {
                $field = $matches[1];

                $value = $data[$field] ?? null;

                if ($value === null || $value === '') {
                    $display = '['.Str::headline($field).']';
                } else {
                    $display = (string) $value;
                }

                return '<span data-template-field="'
                    .e($field)
                    .'">'
                    .e($display)
                    .'</span>';
            },
            $template->body_template ?? ''
        );

        return view(
            'certificates.requests.preview',
            compact(
                'certificateRequest',
                'template',
                'previewData',
                'editableFields',
                'customFields',
                'previewBody'
            )
        );
    }

    /**
     * Generate an official certificate and save its PDF.
     */
    public function issue(
        Request $request,
        CertificateRequest $certificate_request,
        CertificateGenerationService $generationService,
        CertificateDocumentService $documentService
    ): RedirectResponse {
        $this->authorizeStaff($request);

        $certificate_request->load([
            'certificateType.templateSetting',
            'issuedCertificate',
        ]);

        $issuedCertificate = $certificate_request->issuedCertificate;

        // Recover an existing issuance instead of creating a duplicate.
        if ($issuedCertificate) {
            $path = $issuedCertificate->pdf_path;
            $recovered = false;

            if (
                ! $path ||
                ! Storage::disk('local')->exists($path)
            ) {
                $this->ensurePdf($issuedCertificate, $documentService);
                $recovered = true;

                StaffLog::query()->create([
                    'actor_id' => $request->user()->getKey(),
                    'action' => 'certificate.pdf_recovered',
                    'subject_type' => IssuedCertificate::class,
                    'subject_id' => $issuedCertificate->getKey(),
                    'description' => 'Recovered PDF for certificate '
                        ."{$issuedCertificate->certificate_number}.",
                ]);
            }

            return to_route(
                'certificates.show',
                $certificate_request
            )->with(
                'success',
                $recovered
                    ? 'The existing certificate PDF was recovered. No duplicate was created.'
                    : 'This certificate has already been issued. Download the existing PDF.'
            );
        }

        $template = $certificate_request
            ->certificateType
            ->templateSetting;

        abort_unless(
            $template && $template->is_active,
            422,
            'No active certificate template is available.'
        );

        $allowedFields = $template->editable_fields ?? [];

        $rules = [
            'custom_fields' => [
                'sometimes',
                empty($allowedFields)
                    ? 'array'
                    : 'array:'.implode(',', $allowedFields),
                ...(empty($allowedFields) ? ['max:0'] : []),
            ],
        ];

        foreach ($allowedFields as $field) {
            $rules["custom_fields.{$field}"] =
                $field === 'number_of_dependents'
                    ? ['nullable', 'integer', 'min:0']
                    : ['nullable', 'string', 'max:2000'];
        }

        $validated = $request->validate($rules);

        $customFields = $validated['custom_fields'] ?? [];

        // Generate the permanent issuance record.
        $issuedCertificate = $generationService->issue(
            $certificate_request,
            $request->user(),
            $customFields
        );

        // Generate and save the PDF in private server storage.
        $documentService->generatePdf($issuedCertificate);

        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => 'certificate.issued',
            'subject_type' => IssuedCertificate::class,
            'subject_id' => $issuedCertificate->getKey(),
            'description' => 'Issued certificate '
                ."{$issuedCertificate->certificate_number}.",
        ]);

        return to_route(
            'certificates.show',
            $certificate_request
        )->with(
            'success',
            "Certificate {$issuedCertificate->certificate_number} generated and saved successfully."
        );
    }

    /**
     * Download an existing issued certificate PDF.
     */
    public function download(
        Request $request,
        IssuedCertificate $issued_certificate,
        CertificateDocumentService $documentService
    ): StreamedResponse {
        $this->authorizeStaff($request);

        $path = $this->ensurePdf(
            $issued_certificate,
            $documentService
        );

        $this->recordDownload(
            $request,
            $issued_certificate
        );

        return Storage::disk('local')->download(
            $path,
            $issued_certificate->certificate_number.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Ensure that the permanent PDF exists in server storage.
     */
    private function ensurePdf(
        IssuedCertificate $certificate,
        CertificateDocumentService $documentService
    ): string {
        $certificate->refresh();

        $path = $certificate->pdf_path;

        if (
            ! $path ||
            ! Storage::disk('local')->exists($path)
        ) {
            $path = $documentService->generatePdf($certificate);
        }

        abort_unless(
            Storage::disk('local')->exists($path),
            500,
            'The certificate PDF could not be generated.'
        );

        return $path;
    }

    /**
     * Record PDF download activity.
     */
    private function recordDownload(
        Request $request,
        IssuedCertificate $certificate
    ): void {
        $certificate->refresh();

        CertificatePrintLog::query()->create([
            'issued_certificate_id' => $certificate->getKey(),
            'printed_by' => $request->user()->getKey(),
            'action' => 'downloaded',
            'copies' => 1,
            'file_path' => $certificate->pdf_path,
            'printed_at' => now(),
        ]);

        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => 'certificate.downloaded',
            'subject_type' => IssuedCertificate::class,
            'subject_id' => $certificate->getKey(),
            'description' => 'Downloaded certificate '
                ."{$certificate->certificate_number}.",
        ]);
    }
}
