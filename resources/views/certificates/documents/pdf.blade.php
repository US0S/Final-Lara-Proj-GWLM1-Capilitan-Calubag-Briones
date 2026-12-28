
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <title>{{ $template['title'] ?? 'Barangay Certificate' }}</title>

    <style>
        @page {
            margin: 35px 48px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #202020;
            font-size: 12px;
            line-height: 1.7;
        }

        .document {
            border: 3px double #28583d;
            padding: 25px 30px;
            min-height: 850px;
        }

        .header {
            text-align: center;
            border-bottom: 1px solid #28583d;
            padding-bottom: 15px;
        }

        .seal {
            width: 65px;
            height: 65px;
            border: 2px solid #28583d;
            border-radius: 50%;
            margin: 0 auto 10px;
            text-align: center;
            line-height: 65px;
            color: #28583d;
            font-weight: bold;
            font-size: 10px;
        }

        .header h2 {
            margin: 3px 0;
            font-size: 17px;
            color: #28583d;
        }

        .header p {
            margin: 2px 0;
        }

        .document-title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin: 45px 0 35px;
            color: #28583d;
        }

        .body-content {
            text-align: justify;
            line-height: 2;
            min-height: 300px;
        }

        .body-content p {
            margin-bottom: 18px;
        }

        .certificate-number {
            margin-top: 30px;
            font-size: 11px;
        }

        .date-issued {
            margin-top: 25px;
        }

        .signatories {
            margin-top: 75px;
            width: 100%;
        }

        .signature {
            text-align: center;
            width: 50%;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 0;
        }

        .signature-position {
            margin-top: 2px;
        }

        .footer {
            text-align: center;
            font-size: 9px;
            margin-top: 45px;
            color: #666;
        }
    </style>
</head>

<body>

<div class="document">

    <div class="header">

        <div class="seal">
            BARANGAY SEAL
        </div>

        <p>REPUBLIC OF THE PHILIPPINES</p>

        <h2>{{ $template['barangay_name'] ?? 'Barangay Bahaghari' }}</h2>

        <p>
            {{ $template['municipality'] ?? '' }}
            @if (!empty($template['province']))
                , {{ $template['province'] }}
            @endif
        </p>

        <p>OFFICE OF THE BARANGAY COUNCIL</p>

    </div>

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
        <strong>Certificate No.:</strong>
        {{ $certificate->certificate_number }}

        <br>

        <strong>Request Control No.:</strong>
        {{ $data['control_number'] ?? '' }}
    </div>

    <table class="signatories">
        <tr>
            <td class="signature">
                <p class="signature-name">
                    {{ $template['signatory_name'] ?? '________________________' }}
                </p>

                <p class="signature-position">
                    {{ $template['signatory_position'] ?? 'Punong Barangay' }}
                </p>
            </td>

            <td class="signature">
                <p class="signature-name">
                    {{ $template['second_signatory_name'] ?? '________________________' }}
                </p>

                <p class="signature-position">
                    {{ $template['second_signatory_position'] ?? 'Authorized Signatory' }}
                </p>
            </td>
        </tr>
    </table>

    <div class="footer">
        This document was generated through the Barangay Bahaghari Records and Issuance System.
    </div>

</div>

</body>
</html>
