<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CertificateTemplateWordingSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [

            'BC' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, of legal age, Filipino citizen, and residing at <strong>{{ address }}</strong>, is a registered resident of this barangay.</p>
<p>This certification is issued upon the request of the above-named person for the purpose of <strong>{{ purpose }}</strong>.</p>
<p><strong>Additional Remarks:</strong> {{ additional_remarks }}</p>
HTML,

            'BP' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, has applied for barangay business clearance for the following business:</p>
<p><strong>Business Name:</strong> {{ business_name }}</p>
<p><strong>Business Address:</strong> {{ business_address }}</p>
<p><strong>Nature of Business:</strong> {{ business_nature }}</p>
<p><strong>Purpose of Application:</strong> {{ purpose }}</p>
<p>This certification is issued subject to applicable barangay requirements and approval.</p>
HTML,

            'CI' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, is certified by this office as belonging to an indigent household based on the records and assessment available to this barangay.</p>
<p>This certification is issued for <strong>{{ purpose }}</strong>.</p>
<p><strong>Assessment Remarks:</strong> {{ assessment_remarks }}</p>
HTML,

            'CO' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that, based on the barangay records and documents presented to this office, <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, is recorded as <strong>{{ ownership_description }}</strong>.</p>
<p><strong>Property Description:</strong> {{ property_description }}</p>
<p>This certification reflects barangay records only. It does not constitute a land title, conveyance document, or independent legal determination of ownership.</p>
<p>Purpose: <strong>{{ purpose }}</strong>.</p>
HTML,

            'CR' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong> is a resident of <strong>{{ barangay_name }}</strong>, with address at <strong>{{ address }}</strong>.</p>
<p>The resident has been residing in this barangay for <strong>{{ residency_duration }}</strong>.</p>
<p>This certification is issued upon the request of the above-named resident for <strong>{{ purpose }}</strong>.</p>
<p><strong>Additional Remarks:</strong> {{ additional_remarks }}</p>
HTML,

            'FTJ' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, has requested certification for first-time job seeker purposes.</p>
<p><strong>Application Details:</strong> {{ application_details }}</p>
<p>This document is issued for <strong>{{ purpose }}</strong>, subject to verification of the applicable requirements of Republic Act No. 11261 and its implementing rules.</p>
HTML,

            'GM' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, is known to this barangay based on available community records.</p>
<p>This certification is issued upon request for <strong>{{ purpose }}</strong>.</p>
<p><strong>Additional Remarks:</strong> {{ additional_remarks }}</p>
HTML,

            'SC' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, born on <strong>{{ birth_date }}</strong>, is recorded in this barangay registry with the address <strong>{{ address }}</strong>.</p>
<p><strong>Senior Citizen ID Number:</strong> {{ senior_citizen_id }}</p>
<p>This certification is issued for <strong>{{ purpose }}</strong>, subject to verification of applicable senior citizen eligibility requirements.</p>
HTML,

            'SP' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, has requested certification of solo parent status.</p>
<p><strong>Number of Dependents:</strong> {{ number_of_dependents }}</p>
<p>This certification is issued based on the supporting documents and assessment verified by the authorized barangay personnel.</p>
<p>Purpose: <strong>{{ purpose }}</strong>.</p>
<p><strong>Assessment Remarks:</strong> {{ assessment_remarks }}</p>
HTML,

            'TR' => <<<'HTML'
<p>TO WHOM IT MAY CONCERN:</p>
<p>This is to certify that <strong>{{ resident_name }}</strong>, residing at <strong>{{ address }}</strong>, has requested barangay certification for travel purposes.</p>
<p><strong>Destination:</strong> {{ destination }}</p>
<p><strong>Travel Dates:</strong> {{ travel_dates }}</p>
<p>Purpose: <strong>{{ purpose }}</strong>.</p>
HTML,

        ];

        $this->command?->warn(
            'Direct wording updates are disabled. Use the Certificate Templates editor to publish a new version.'
        );
    }
}
