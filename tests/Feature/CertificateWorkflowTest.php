<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\CertificateTemplateSetting;
use App\Models\CertificateType;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use App\Services\CertificateGenerationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CertificateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Resident $resident;

    private CertificateType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->staff = User::where('role', 'staff')->firstOrFail();
        $purok = Purok::query()->create([
            'code' => 'P-01',
            'name' => 'Purok 1',
        ]);

        $household = Household::query()->create([
            'purok_id' => $purok->id,
            'household_code' => 'HH-CERT-TEST',
            'house_number' => '12',
            'street' => 'Test Street',
        ]);

        $resident = Resident::query()->create([
            'household_id' => $household->id,
            'first_name' => 'Maria',
            'middle_name' => 'Test',
            'last_name' => 'Santos',
            'suffix' => '',
            'sex' => 'female',
            'birth_date' => '1990-05-04',
            'birthplace' => 'Quezon City',
            'civil_status' => 'single',
            'citizenship' => 'Filipino',
            'religion' => 'Roman Catholic',
            'educational_attainment' => 'College',
            'is_registered_voter' => true,
            'occupation' => 'Employee',
            'sector' => '',
            'residency_status' => 'active',
            'profile_status' => 'active',
        ]);

        $resident->forceFill([
            'resident_code' => sprintf(
                'BB-%d-%04d',
                now()->year,
                $resident->id
            ),
        ])->save();

        $this->resident = $resident;
        $this->type = CertificateType::create(['code' => 'QA-WF', 'name' => 'Workflow Test', 'fee' => 50, 'is_active' => true]);
        CertificateTemplateSetting::create([
            'certificate_type_id' => $this->type->id, 'template_name' => 'Workflow Test',
            'template_code' => 'QA-WF', 'version' => 1, 'barangay_name' => 'Barangay Bahaghari',
            'paper_size' => 'A4', 'orientation' => 'portrait', 'title' => 'WORKFLOW TEST',
            'body_template' => '<p>{{ resident_name }}: {{ purpose }}</p>',
            'editable_fields' => ['purpose'], 'is_active' => true,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return array_replace(['resident_id' => $this->resident->id, 'certificate_type_id' => $this->type->id, 'purpose' => 'QA workflow'], $overrides);
    }

    private function requestRecord(string $status = 'pending', ?int $fee = 50): CertificateRequest
    {
        return CertificateRequest::create($this->data(['control_number' => 'CERT-QA-WF', 'status' => $status, 'required_fee' => $fee, 'requested_at' => now()]));
    }

    private function pay(CertificateRequest $record, int $amount = 50): void
    {
        $record->payments()->create(['received_by' => $this->staff->id, 'or_number' => 'QA-OR-1', 'amount' => $amount, 'status' => 'paid', 'payment_method' => 'cash', 'paid_at' => now()]);
    }

    private function issue(CertificateRequest $record)
    {
        return app(CertificateGenerationService::class)->issue($record, $this->staff, ['purpose' => 'QA document']);
    }

    private function blocked(CertificateRequest $record, string $key): void
    {
        try {
            $this->issue($record);
            $this->fail('Issuance unexpectedly allowed.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_guest_cannot_access_requests(): void
    {
        $this->get(route('certificates.index'))->assertRedirect(route('login'));
    }

    public function test_inactive_staff_cannot_access_requests(): void
    {
        $this->staff->forceFill(['is_active' => false])->save();
        $this->actingAs($this->staff)->get(route('certificates.index'))->assertRedirect(route('login'));
    }

    public function test_new_request_snapshots_fee(): void
    {
        $this->actingAs($this->staff)->post(route('certificates.store'), $this->data())->assertRedirect(route('certificates.index'));
        $this->assertDatabaseHas('certificate_requests', ['resident_id' => $this->resident->id, 'required_fee' => 50, 'status' => 'pending']);
    }

    public function test_client_cannot_set_required_fee(): void
    {
        $this->actingAs($this->staff)->post(route('certificates.store'), $this->data(['required_fee' => 0]))->assertSessionHasErrors('required_fee');
        $this->assertDatabaseCount('certificate_requests', 0);
    }

    public function test_inactive_type_cannot_be_requested(): void
    {
        $this->type->update(['is_active' => false]);
        $this->actingAs($this->staff)->post(route('certificates.store'), $this->data())->assertSessionHasErrors('certificate_type_id');
    }

    public function test_catalog_fee_change_preserves_existing_request_fee(): void
    {
        $r = $this->requestRecord();
        $this->type->update(['fee' => 75]);
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'approved']))->assertRedirect(route('certificates.show', $r));
        $this->assertSame('50.00', $r->fresh()->required_fee);
    }

    public function test_pending_request_cannot_skip_approval(): void
    {
        $r = $this->requestRecord('pending', 0);
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'released']))->assertStatus(422);
        $this->assertSame('pending', $r->fresh()->status);
    }

    public function test_unpaid_request_cannot_be_released(): void
    {
        $r = $this->requestRecord('approved');
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'released']))->assertStatus(422);
        $this->assertSame('approved', $r->fresh()->status);
    }

    public function test_payment_uses_stored_fee_and_blocks_duplicate(): void
    {
        $r = $this->requestRecord('approved');
        $this->type->update(['fee' => 75]);
        $this->actingAs($this->staff)->post(route('certificates.payment.store', $r), ['or_number' => 'QA-OR-1', 'payment_method' => 'cash'])->assertRedirect(route('certificates.show', $r));
        $this->assertSame('50.00', $r->payments()->firstOrFail()->amount);
        $this->post(route('certificates.payment.store', $r), ['or_number' => 'QA-OR-2', 'payment_method' => 'cash'])->assertStatus(422);
        $this->assertSame(1, $r->payments()->count());
    }

    public function test_free_request_cannot_accept_payment(): void
    {
        $r = $this->requestRecord('approved', 0);
        $this->actingAs($this->staff)->get(route('certificates.payment.create', $r))->assertStatus(422);
        $this->post(route('certificates.payment.store', $r), ['or_number' => 'QA-OR-1', 'payment_method' => 'cash'])->assertStatus(422);
        $this->assertSame(0, $r->payments()->count());
    }

    public function test_paid_request_cannot_change_type(): void
    {
        $r = $this->requestRecord('approved');
        $this->pay($r);
        $other = CertificateType::create(['code' => 'QA-OTHER', 'name' => 'Other', 'fee' => 0, 'is_active' => true]);

        CertificateTemplateSetting::create([
            'certificate_type_id' => $other->id,
            'template_name' => 'Other',
            'template_code' => 'QA-OTHER',
            'version' => 1,
            'barangay_name' => 'Barangay Bahaghari',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'title' => 'OTHER CERTIFICATE',
            'body_template' => '<p>{{ resident_name }}: {{ purpose }}</p>',
            'editable_fields' => ['purpose'],
            'is_active' => true,
        ]);
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['certificate_type_id' => $other->id, 'status' => 'approved']))->assertStatus(422);
        $this->assertEquals($this->type->id, $r->fresh()->certificate_type_id);
    }

    public function test_finalized_request_cannot_be_edited(): void
    {
        $r = $this->requestRecord('released');
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'released']))->assertForbidden();
    }

    public function test_paid_request_can_release_and_issue(): void
    {
        $r = $this->requestRecord('approved');
        $this->pay($r);
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'released']))->assertRedirect(route('certificates.show', $r));
        $this->assertSame('released', $r->fresh()->status);
        $certificate = $this->issue($r);
        $this->assertSame('QA document', $certificate->custom_fields['purpose']);
        $this->assertSame(1, $r->issuedCertificate()->count());
    }

    public function test_free_request_can_release_and_issue_without_payment(): void
    {
        $r = $this->requestRecord('approved', 0);
        $this->actingAs($this->staff)->put(route('certificates.update', $r), $this->data(['status' => 'released']))->assertRedirect(route('certificates.show', $r));
        $this->issue($r);
        $this->assertSame(0, $r->payments()->count());
        $this->assertSame(1, $r->issuedCertificate()->count());
    }

    public function test_historical_unpaid_release_cannot_issue(): void
    {
        $r = $this->requestRecord('released');
        $this->blocked($r, 'payment');
        $this->assertSame(0, $r->issuedCertificate()->count());
        $this->assertSame('released', $r->fresh()->status);
    }

    public function test_insufficient_payment_cannot_issue(): void
    {
        $r = $this->requestRecord('released');
        $this->pay($r, 25);
        $this->blocked($r, 'payment');
        $this->assertSame(0, $r->issuedCertificate()->count());
    }

    public function test_duplicate_issuance_is_blocked(): void
    {
        $r = $this->requestRecord('released', 0);
        $this->issue($r);
        $this->blocked($r, 'certificate');
        $this->assertSame(1, $r->issuedCertificate()->count());
    }

    public function test_unreleased_request_cannot_issue(): void
    {
        $r = $this->requestRecord('approved', 0);
        $this->blocked($r, 'certificate');
        $this->assertSame(0, $r->issuedCertificate()->count());
    }
}
