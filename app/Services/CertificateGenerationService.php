<?php

namespace App\Services;

use App\Models\CertificateRequest;
use App\Models\IssuedCertificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CertificateGenerationService
{
    public function issue(
        CertificateRequest $request,
        User $issuer,
        array $customFields = []
    ): IssuedCertificate {
        abort_unless(
            $issuer->is_active === true
                && in_array($issuer->role, ['admin', 'staff'], true),
            403,
            'Only active authorized personnel can issue certificates.'
        );

        return DB::transaction(function () use (
            $request,
            $issuer,
            $customFields
        ) {
            $certificateRequest = CertificateRequest::query()
                ->with([
                    'resident.household.purok',
                    'certificateType',
                    'payments',
                    'issuedCertificate',
                ])
                ->lockForUpdate()
                ->findOrFail($request->id);

            // Only released requests can generate certificates.
            if ($certificateRequest->status !== 'released') {
                throw ValidationException::withMessages([
                    'certificate' =>
                        'Only released certificate requests can generate official certificates.',
                ]);
            }

            // Prevent duplicate certificate issuance.
            if ($certificateRequest->issuedCertificate) {
                throw ValidationException::withMessages([
                    'certificate' =>
                        'An issued certificate already exists for this request. Download the existing PDF instead.',
                ]);
            }

            $type = $certificateRequest->certificateType;

            // Use the permanent fee stored on the request.
            $requiredFee = $certificateRequest->required_fee;

            // Never interpret a missing fee as a free certificate.
            if ($requiredFee === null) {
                throw ValidationException::withMessages([
                    'payment' =>
                        'The required fee is missing. This request requires reconciliation before issuance.',
                ]);
            }

            // Verify the full stored required payment.
            if ((float) $requiredFee > 0) {
                $isPaid = $certificateRequest->payments()
                    ->where('status', 'paid')
                    ->where('amount', '>=', $requiredFee)
                    ->exists();

                if (! $isPaid) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'The full certificate fee must be paid before issuance.',
                    ]);
                }
            }

            // Retrieve the active certificate template.
            $template = $type->templateSetting()
                ->where('is_active', true)
                ->first();

            if (! $template) {
                throw ValidationException::withMessages([
                    'template' =>
                        'No active template is configured for this certificate type.',
                ]);
            }

            // Revalidate the published template before issuance.
            app(CertificatePlaceholderService::class)->validate(
                $template->body_template,
                $template->editable_fields ?? []
            );

            foreach (['logo_path', 'seal_path'] as $field) {
                $path = $template->{$field};

                if ($path !== null
                    && ! app(CertificateAssetService::class)->exists($path)) {
                    throw ValidationException::withMessages([
                        'template' =>
                            'A published branding image is missing. Contact the administrator.',
                    ]);
                }
            }

            // Validate editable certificate fields.
            $allowedFields = $template->editable_fields ?? [];

            foreach (array_keys($customFields) as $field) {
                if (! in_array($field, $allowedFields, true)) {
                    throw ValidationException::withMessages([
                        'custom_fields' =>
                            "The field {$field} is not editable for this certificate.",
                    ]);
                }
            }

            $resident = $certificateRequest->resident;
            $household = $resident->household;
            $purok = $household?->purok;

            // Construct the resident's complete name.
            $residentName = trim(implode(' ', array_filter([
                $resident->first_name,
                $resident->middle_name,
                $resident->last_name,
                $resident->suffix,
            ])));

            // Construct the resident's registered address.
            $addressParts = array_filter([
                $household?->house_number,
                $household?->street,
                $purok?->name,
                $purok?->sitio,
                $template->barangay_name,
                $template->municipality,
                $template->province,
            ]);

            $address = implode(', ', $addressParts);

            $issuedAt = now();

            // Permanent snapshot of resident and request information.
            $dataSnapshot = [
                'resident_name' => $residentName,
                'resident_code' => $resident->resident_code,

                'first_name' => $resident->first_name,
                'middle_name' => $resident->middle_name,
                'last_name' => $resident->last_name,
                'suffix' => $resident->suffix,

                'birth_date' => $resident->birth_date
                    ? $resident->birth_date->format('F d, Y')
                    : null,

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

                'issued_at' => $issuedAt->format('F d, Y'),
                'issued_at_iso' => $issuedAt->toISOString(),
            ];

            // Permanent snapshot of the certificate template.
            $templateSnapshot = [
                'layout_version' => 2,
                'template_name' => $template->template_name,
                'template_code' => $template->template_code,
                'version' => $template->version,

                'title' => $template->title,
                'body_template' => $template->body_template,

                'barangay_name' => $template->barangay_name,
                'municipality' => $template->municipality,
                'province' => $template->province,

                'logo_path' => $template->logo_path,
                'seal_path' => $template->seal_path,

                'paper_size' => $template->paper_size,
                'orientation' => $template->orientation,

                'signatory_name' => $template->signatory_name,
                'signatory_position' => $template->signatory_position,

                'second_signatory_name' => $template->second_signatory_name,
                'second_signatory_position' => $template->second_signatory_position,
            ];

            // Generate the permanent certificate number.
            $certificateNumber = 'BB-'
                .$certificateRequest->control_number;

            // Create the issued certificate record.
            $issuedCertificate = IssuedCertificate::query()->create([
                'certificate_request_id' => $certificateRequest->id,
                'resident_id' => $resident->id,
                'certificate_type_id' => $type->id,

                'issued_by' => $issuer->id,

                'certificate_number' => $certificateNumber,

                'template_code' => $template->template_code,
                'template_version' => $template->version,

                'data_snapshot' => $dataSnapshot,
                'template_snapshot' => $templateSnapshot,
                'custom_fields' => $customFields,

                'issued_at' => $issuedAt,
            ]);

            return $issuedCertificate;
        }, 3);
    }
}
