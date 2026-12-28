<?php

namespace Database\Seeders;

use App\Models\CertificateTemplateSetting;
use App\Models\CertificateTemplateVersion;
use App\Models\CertificateType;
use Illuminate\Database\Seeder;

class CertificateTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'code' => 'BC',
                'name' => 'Barangay Clearance',
                'title' => 'BARANGAY CLEARANCE',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    of legal age, Filipino citizen, and residing at
                    <strong>{{ address }}</strong>, is a registered resident
                    of this barangay.</p>
                    <p>This certification is issued upon the request of the
                    above-named person for the purpose of
                    <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['purpose', 'additional_remarks'],
            ],
            [
                'code' => 'CR',
                'name' => 'Certificate of Residency',
                'title' => 'CERTIFICATE OF RESIDENCY',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>
                    is a resident of <strong>{{ barangay_name }}</strong>,
                    with address at <strong>{{ address }}</strong>.</p>
                    <p>This certification is issued upon the request of the
                    above-named resident for <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['purpose', 'residency_duration', 'additional_remarks'],
            ],
            [
                'code' => 'CI',
                'name' => 'Certificate of Indigency',
                'title' => 'CERTIFICATE OF INDIGENCY',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, is certified
                    by this office as belonging to an indigent household
                    based on the records and assessment available to this barangay.</p>
                    <p>This certification is issued for
                    <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['purpose', 'assessment_remarks'],
            ],
            [
                'code' => 'GM',
                'name' => 'Certificate of Good Moral Character',
                'title' => 'CERTIFICATE OF GOOD MORAL CHARACTER',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, is known to
                    this barangay based on available community records.</p>
                    <p>This certification is issued upon request for
                    <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['purpose', 'additional_remarks'],
            ],
            [
                'code' => 'FTJ',
                'name' => 'First Time Job Seeker Certificate',
                'title' => 'FIRST TIME JOB SEEKER CERTIFICATE',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, has requested
                    certification for first-time job seeker purposes.</p>
                    <p>This document is issued for
                    <strong>{{ purpose }}</strong>, subject to verification
                    of the applicable requirements of Republic Act No. 11261
                    and its implementing rules.</p>',
                'fields' => ['purpose', 'application_details'],
            ],
            [
                'code' => 'BP',
                'name' => 'Barangay Business Clearance',
                'title' => 'BARANGAY BUSINESS CLEARANCE',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, has applied
                    for barangay business clearance for the following business:</p>
                    <p><strong>Business Name:</strong> {{ business_name }}</p>
                    <p><strong>Business Address:</strong> {{ business_address }}</p>
                    <p><strong>Nature of Business:</strong> {{ business_nature }}</p>
                    <p>This certification is issued subject to applicable
                    barangay requirements and approval.</p>',
                'fields' => [
                    'business_name',
                    'business_address',
                    'business_nature',
                    'purpose',
                ],
            ],
            [
                'code' => 'SP',
                'name' => 'Solo Parent Certification',
                'title' => 'SOLO PARENT CERTIFICATION',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, has requested
                    certification of solo parent status.</p>
                    <p>This certification is issued based on the supporting
                    documents and assessment verified by the authorized
                    barangay personnel.</p>
                    <p>Purpose: <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['purpose', 'number_of_dependents', 'assessment_remarks'],
            ],
            [
                'code' => 'SC',
                'name' => 'Senior Citizen Certification',
                'title' => 'SENIOR CITIZEN CERTIFICATION',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    born on <strong>{{ birth_date }}</strong>, is recorded
                    in this barangay registry with the address
                    <strong>{{ address }}</strong>.</p>
                    <p>This certification is issued for
                    <strong>{{ purpose }}</strong>, subject to verification
                    of applicable senior citizen eligibility requirements.</p>',
                'fields' => ['purpose', 'senior_citizen_id'],
            ],
            [
                'code' => 'TR',
                'name' => 'Barangay Travel Certification',
                'title' => 'BARANGAY TRAVEL CERTIFICATION',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that <strong>{{ resident_name }}</strong>,
                    residing at <strong>{{ address }}</strong>, has requested
                    barangay certification for travel purposes.</p>
                    <p><strong>Destination:</strong> {{ destination }}</p>
                    <p><strong>Travel Dates:</strong> {{ travel_dates }}</p>
                    <p>Purpose: <strong>{{ purpose }}</strong>.</p>',
                'fields' => ['destination', 'travel_dates', 'purpose'],
            ],
            [
                'code' => 'CO',
                'name' => 'Certificate of Ownership',
                'title' => 'BARANGAY CERTIFICATION OF RECORDED OWNERSHIP',
                'body' => '<p>TO WHOM IT MAY CONCERN:</p>
                    <p>This is to certify that, based on the barangay records
                    and documents presented to this office,
                    <strong>{{ resident_name }}</strong>, residing at
                    <strong>{{ address }}</strong>, is recorded as
                    <strong>{{ ownership_description }}</strong>.</p>
                    <p><strong>Property Description:</strong>
                    {{ property_description }}</p>
                    <p>This certification reflects barangay records only.
                    It does not constitute a land title, conveyance document,
                    or independent legal determination of ownership.</p>
                    <p>Purpose: <strong>{{ purpose }}</strong>.</p>',
                'fields' => [
                    'ownership_description',
                    'property_description',
                    'purpose',
                ],
            ],
        ];

        foreach ($templates as $template) {
            $certificateType = CertificateType::query()
                ->where('code', $template['code'])
                ->firstOrFail();

            $setting = CertificateTemplateSetting::query()->firstOrCreate(
                [
                    'certificate_type_id' => $certificateType->id,
                ],
                [
                    'template_name' => $template['name'],
                    'template_code' => $template['code'],
                    'version' => 1,
                    'barangay_name' => 'Barangay Bahaghari',
                    'paper_size' => 'A4',
                    'orientation' => 'portrait',
                    'title' => $template['title'],
                    'body_template' => $template['body'],
                    'editable_fields' => $template['fields'],
                    'is_active' => true,
                ]
            );
            if ($setting->wasRecentlyCreated) {
                CertificateTemplateVersion::query()->create([
                    'certificate_type_id' => $certificateType->id,
                    'version' => $setting->version,
                    'template_snapshot' => $setting->fresh()->only([
                        'template_name', 'template_code', 'version',
                        'barangay_name', 'municipality', 'province',
                        'logo_path', 'seal_path', 'paper_size',
                        'orientation', 'title', 'body_template',
                        'editable_fields', 'signatory_name',
                        'signatory_position', 'second_signatory_name',
                        'second_signatory_position', 'is_active',
                    ]),
                    'published_by' => null,
                    'published_at' => null,
                    'change_summary' => 'Initial seeded certificate template.',
                ]);
            }
        }
    }
}
