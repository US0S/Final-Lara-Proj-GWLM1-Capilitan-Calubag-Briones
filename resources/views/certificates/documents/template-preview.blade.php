@php
    $isPreview = $isPreview ?? true;
    $paper = strtolower($template['paper_size'] ?? 'a4');
    $landscape = ($template['orientation'] ?? 'portrait') === 'landscape';

    $dimensions = match ($paper) {
        'letter' => [612, 792],
        'legal' => [612, 1008],
        default => [595.28, 841.89],
    };

    $pageHeight = $landscape ? $dimensions[0] : $dimensions[1];
    $documentHeight = $pageHeight - 92;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $isPreview ? "Certificate Draft Preview" : ($template["title"] ?? "Barangay Certificate") }}</title>

    <style>
        @page {
            margin: 28pt 36pt;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #202020;
            line-height: 1.6;
        }

        .document {
            border: 3px double #28583d;
            padding: 20pt;
        }

        .preview-notice {
            text-align: center;
            color: #a12b2b;
            background: #fff1f1;
            border: 1px solid #a12b2b;
            padding: 6pt;
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 18pt;
        }

        .watermark {
            position: fixed;
            top: 40%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 44pt;
            font-weight: bold;
            color: #eeeeee;
            transform: rotate(-30deg);
            z-index: -1;
        }

        .header {
            width: 100%;
            border-bottom: 1px solid #28583d;
            padding-bottom: 12pt;
        }

        .branding {
            width: 72pt;
            text-align: center;
            vertical-align: middle;
        }

        .branding img {
            max-width: 65pt;
            max-height: 65pt;
        }

        .header-text {
            text-align: center;
            vertical-align: middle;
        }

        .header-text p {
            margin: 2pt 0;
            font-size: 9pt;
        }

        .header-text h2 {
            margin: 4pt 0;
            font-size: 15pt;
            color: #28583d;
        }

        .document-title {
            text-align: center;
            font-size: 18pt;
            font-weight: bold;
            color: #28583d;
            margin: 25pt 0;
        }

        .body-content {
            text-align: justify;
            line-height: 1.8;
            overflow-wrap: break-word;
        }

        .body-content p {
            margin: 0 0 12pt;
        }

        .body-content li {
            margin-bottom: 4pt;
        }

        .ql-align-left {
            text-align: left;
        }

        .ql-align-center {
            text-align: center;
        }

        .ql-align-right {
            text-align: right;
        }

        .ql-align-justify {
            text-align: justify;
        }

        .date-issued {
            margin-top: 18pt;
        }

        .certificate-number {
            margin-top: 12pt;
            font-size: 9pt;
        }

        .validation-section {
            width: 100%;
            margin-top: 30pt;
            page-break-inside: avoid;
        }

        .stamp-column {
            width: 30%;
            text-align: center;
            vertical-align: middle;
        }

        .stamp-area {
            width: 85pt;
            height: 85pt;
            border: 1px dashed #999999;
            margin: auto;
            border-radius: 50%;
        }

        .stamp-label {
            font-size: 8pt;
            color: #777777;
            margin-top: 5pt;
        }

        .signature-column {
            width: 70%;
            vertical-align: middle;
            text-align: center;
        }

        .signature {
            margin: 22pt auto 12pt;
            width: 85%;
        }

        .signature-name {
            border-top: 1px solid #333333;
            font-weight: bold;
            padding-top: 4pt;
            margin: 0;
        }

        .signature-position {
            font-size: 9pt;
            margin: 2pt 0;
        }

        .footer {
            border-top: 1px solid #28583d;
            margin-top: 25pt;
            padding-top: 8pt;
            text-align: center;
            font-size: 8pt;
            color: #555555;
        }

        .validation-notice {
            font-weight: bold;
            color: #333333;
        }
    
        /* Compact shared certificate layout */
        @page {
            margin: 22pt 30pt;
        }

        body {
            line-height: 1.4;
        }

        .document {
            padding: 15pt;
        }

        .preview-notice {
            margin-bottom: 10pt;
            padding: 4pt;
        }

        .header {
            padding-bottom: 8pt;
        }

        .branding img {
            max-width: 55pt;
            max-height: 55pt;
        }

        .document-title {
            margin: 16pt 0;
        }

        .body-content {
            line-height: 1.5;
        }

        .body-content p {
            margin: 0 0 8pt;
        }

        .date-issued {
            margin-top: 10pt;
        }

        .certificate-number {
            margin-top: 8pt;
        }

        .validation-section {
            margin-top: 16pt;
        }

        .stamp-area {
            width: 80pt;
            height: 80pt;
        }

        .signature {
            margin: 16pt auto 8pt;
        }

        .footer {
            margin-top: 12pt;
            padding-top: 5pt;
        }

        .footer p {
            margin: 3pt 0;
        }


        /* Formal full-page certificate layout */

        @page {
            margin: 24pt 28pt;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
        }

        .document {
            border: 3px double #28583d;
            padding: 15pt;
            min-height: {{ $documentHeight }}pt;
        }

        .preview-notice {
            padding: 4pt;
            margin-bottom: 10pt;
            font-size: 8pt;
        }

        .header {
            padding-bottom: 10pt;
        }

        .branding img {
            max-width: 62pt;
            max-height: 62pt;
        }

        .document-title {
            font-size: 19pt;
            margin: 18pt 0;
        }

        .body-content {
            min-height: {{ $landscape ? 75 : max(150, $pageHeight - 600) }}pt;
            font-size: 11pt;
            line-height: 1.55;
        }

        .body-content p {
            margin: 0 0 9pt;
        }

        .date-issued {
            margin-top: 10pt;
        }

        .certificate-number {
            margin-top: 8pt;
            font-size: 8pt;
        }

        .validation-section {
            margin-top: 18pt;
            page-break-inside: avoid;
        }

        .stamp-area {
            width: 80pt;
            height: 80pt;
        }

        .signature {
            margin: 18pt auto 10pt;
        }

        .footer {
            margin-top: 14pt;
            padding-top: 6pt;
            font-size: 8pt;
            page-break-inside: avoid;
        }

        .footer p {
            margin: 3pt 0;
        }

</style>
</head>

<body>

@if($isPreview)
<div class="watermark">DRAFT PREVIEW</div>
@endif

<div class="document">

    @if($isPreview)
    <div class="preview-notice">
        DRAFT PREVIEW - NOT VALID FOR ISSUANCE
    </div>

    @endif
    <table class="header">
        <tr>
            <td class="branding">
                @if($logoUri)
                    <img src="{{ $logoUri }}" alt="Barangay Logo">
                @endif
            </td>

            <td class="header-text">
                <p>REPUBLIC OF THE PHILIPPINES</p>

                <h2>
                    {{ $template['barangay_name'] ?? 'Barangay Bahaghari' }}
                </h2>

                <p>
                    {{ implode(', ', array_filter([
                        $template['municipality'] ?? null,
                        $template['province'] ?? null
                    ])) }}
                </p>

                <p>OFFICE OF THE BARANGAY COUNCIL</p>
            </td>

            <td class="branding">
                @if($sealUri)
                    <img src="{{ $sealUri }}" alt="Printed Barangay Seal">
                @endif
            </td>
        </tr>
    </table>

    <div class="document-title">
        {{ $template['title'] ?? 'BARANGAY CERTIFICATE' }}
    </div>

    <div class="body-content">
        {!! $body !!}
    </div>

    <div class="date-issued">
        Issued this {{ $data['issued_at'] ?? '' }}.
    </div>

    <div class="certificate-number">
        <strong>Certificate No.:</strong> {{ $isPreview ? "PREVIEW ONLY" : $certificate->certificate_number }}

        <br>

        <strong>Request Control No.:</strong> {{ $isPreview ? "PREVIEW ONLY" : ($data["control_number"] ?? "") }}
    </div>

    <table class="validation-section">
        <tr>
            <td class="stamp-column">

                <div class="stamp-area"></div>

                <div class="stamp-label">
                    Space for physical validation stamp
                </div>

            </td>

            <td class="signature-column">

                <div class="signature">
                    <p class="signature-name">
                        {{ $template['signatory_name'] ?? 'Authorized Signatory' }}
                    </p>

                    <p class="signature-position">
                        {{ $template['signatory_position'] ?? 'Punong Barangay' }}
                    </p>
                </div>

                @if(!empty($template['second_signatory_name']) || !empty($template['second_signatory_position']))
                    <div class="signature">
                        <p class="signature-name">
                            {{ $template['second_signatory_name'] ?? '' }}
                        </p>

                        <p class="signature-position">
                            {{ $template['second_signatory_position'] ?? '' }}
                        </p>
                    </div>
                @endif

            </td>
        </tr>
    </table>

    <div class="footer">

        <p class="validation-notice">
            Not valid without authorized signature and official physical stamp.
        </p>

        <p>
            Generated through the Barangay Bahaghari
            Records and Issuance System.
        </p>

        <p>
            @if($isPreview) Sample information only. This is not an issued certificate. @endif
        </p>

    </div>

</div>

</body>
</html>
