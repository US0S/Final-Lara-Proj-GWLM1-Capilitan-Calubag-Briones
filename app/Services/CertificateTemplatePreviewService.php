<?php

namespace App\Services;

use App\Models\CertificateType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class CertificateTemplatePreviewService
{
    public function __construct(
        private readonly CertificateAssetService $assets,
        private readonly CertificateTemplateSanitizer $sanitizer,
        private readonly CertificatePlaceholderService $placeholders
    ) {}

    /**
     * @param  array<string, mixed>  $template
     */
    public function preview(
        CertificateType $type,
        array $template
    ): Response {
        $bodyTemplate = $this->sanitizer->sanitize(
            $template['body_template'] ?? ''
        );

        $fields = $template['editable_fields'] ?? [];

        $this->placeholders->validate($bodyTemplate, $fields);

        $data = [
            'resident_name' => 'Juan A. Dela Cruz',
            'resident_code' => 'DEMO-RES-001',
            'first_name' => 'Juan',
            'middle_name' => 'Andres',
            'last_name' => 'Dela Cruz',
            'suffix' => '',
            'birth_date' => 'January 15, 1995',
            'birthplace' => 'Sample Municipality',
            'citizenship' => 'Filipino',
            'civil_status' => 'Single',
            'sex' => 'Male',
            'occupation' => 'Employee',
            'address' => 'Purok 1, Barangay Bahaghari',
            'household_code' => 'DEMO-HH-001',
            'purok' => 'Purok 1',
            'barangay_name' => $template['barangay_name'] ?? '',
            'municipality' => $template['municipality'] ?? '',
            'province' => $template['province'] ?? '',
            'control_number' => 'PREVIEW-ONLY',
            'certificate_type' => $type->name,
            'certificate_code' => $type->code,
            'issued_at' => now()->format('F d, Y'),
            'issued_at_iso' => now()->toISOString(),
            'purpose' => 'Sample employment requirements',
        ];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $data)) {
                $data[$field] = 'Sample '.str_replace('_', ' ', $field);
            }
        }

        $body = preg_replace_callback(
            '/{{\s*([a-zA-Z0-9_]+)\s*}}/',
            fn (array $matches): string => e((string) ($data[$matches[1]] ?? '')),
            $bodyTemplate
        );

        $paperSize = $template['paper_size'] ?? 'A4';
        $orientation = $template['orientation'] ?? 'portrait';

        if (! in_array($paperSize, ['A4', 'letter', 'legal'], true)) {
            $paperSize = 'A4';
        }

        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        $pdf = Pdf::loadView(
            'certificates.documents.template-preview',
            [
                'template' => $template,
                'data' => $data,
                'body' => $body,
                'logoUri' => $this->assets->dataUri(
                    $template['logo_path'] ?? null
                ),
                'sealUri' => $this->assets->dataUri(
                    $template['seal_path'] ?? null
                ),
            ]
        );

        $pdf->setPaper($paperSize, $orientation);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="certificate-draft-preview.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
