<?php

namespace App\Services;

use App\Models\IssuedCertificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CertificateDocumentService
{
    public function generatePdf(IssuedCertificate $certificate): string
    {
        $certificate->refresh();

        $disk = Storage::disk('local');

        // Preserve previously generated official PDFs.
        if (
            $certificate->pdf_path &&
            $disk->exists($certificate->pdf_path)
        ) {
            return $certificate->pdf_path;
        }

        $data = array_merge(
            $certificate->data_snapshot ?? [],
            $certificate->custom_fields ?? []
        );

        $template = $certificate->template_snapshot ?? [];

        $layoutVersion = (int) ($template['layout_version'] ?? 1);

        $bodyTemplate = $template['body_template'] ?? '';

        if ($layoutVersion === 2) {
            $bodyTemplate = app(
                CertificateTemplateSanitizer::class
            )->sanitize($bodyTemplate);
        }

        $body = preg_replace_callback(
            '/{{\s*([a-zA-Z0-9_]+)\s*}}/',
            function (array $matches) use ($data): string {
                return e((string) ($data[$matches[1]] ?? ''));
            },
            $bodyTemplate
        );

        $document = [
            'certificate' => $certificate,
            'data' => $data,
            'template' => $template,
            'body' => $body,
        ];

        if ($layoutVersion === 2) {
            $assets = app(CertificateAssetService::class);

            $document['isPreview'] = false;

            $document['logoUri'] = $assets->dataUri(
                $template['logo_path'] ?? null
            );

            $document['sealUri'] = $assets->dataUri(
                $template['seal_path'] ?? null
            );

            $view = 'certificates.documents.template-preview';

        } elseif ($layoutVersion === 1) {
            $view = 'certificates.documents.pdf';

        } else {
            throw new RuntimeException(
                'Unsupported certificate layout version.'
            );
        }

        $paperSize = $template['paper_size'] ?? 'A4';

        if (! in_array($paperSize, ['A4', 'letter', 'legal'], true)) {
            $paperSize = 'A4';
        }

        $orientation = $template['orientation'] ?? 'portrait';

        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        $pdf = Pdf::loadView($view, $document);

        $pdf->setPaper($paperSize, $orientation);

        $path = 'certificates/issued/'
            .$certificate->certificate_number
            .'.pdf';

        if (! $disk->put($path, $pdf->output())) {
            throw new RuntimeException(
                'Unable to save the official certificate PDF.'
            );
        }

        $certificate->update([
            'pdf_path' => $path,
        ]);

        return $path;
    }
}
