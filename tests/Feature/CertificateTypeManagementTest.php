<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private CertificateType $certificateType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::query()
            ->where('role', 'admin')
            ->firstOrFail();

        $this->staff = User::query()
            ->where('role', 'staff')
            ->firstOrFail();

        $this->certificateType = CertificateType::query()->create([
            'code' => 'QA-EXISTING',
            'name' => 'Existing Test Certificate',
            'description' => 'Existing certificate fixture.',
            'fee' => 50,
            'is_active' => true,
        ]);
    }

    private function certificateData(array $overrides = []): array
    {
        return array_replace([
            'code' => 'QA-NEW',
            'name' => 'New Test Certificate',
            'description' => 'Certificate type verification.',
            'fee' => 25,
            'is_active' => true,
        ], $overrides);
    }

    private function createCertificateRequest(): CertificateRequest
    {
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

        return CertificateRequest::query()->create([
            'control_number' => 'CERT-QA-0001',
            'resident_id' => $resident->id,
            'certificate_type_id' => $this->certificateType->id,
            'processed_by' => null,
            'purpose' => 'Testing certificate type protection.',
            'status' => 'pending',
            'requested_at' => now(),
        ]);
    }

    public function test_guest_cannot_access_certificate_types(): void
    {
        $this->get(route('certificate-types.index'))
            ->assertRedirect(route('login'));

        $this->post(
            route('certificate-types.store'),
            $this->certificateData()
        )->assertRedirect(route('login'));

        $this->assertDatabaseMissing('certificate_types', [
            'code' => 'QA-NEW',
        ]);
    }

    public function test_inactive_staff_cannot_access_certificate_types(): void
    {
        $this->staff->forceFill([
            'is_active' => false,
        ])->save();

        $this->actingAs($this->staff)
            ->get(route('certificate-types.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'This account has been deactivated. Contact an administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_staff_can_view_certificate_types(): void
    {
        $this->actingAs($this->staff)
            ->get(route('certificate-types.index'))
            ->assertOk()
            ->assertSee('Existing Test Certificate');

        $this->get(route('certificate-types.index', [
            'search' => 'QA-EXISTING',
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('Existing Test Certificate');
    }

    public function test_staff_cannot_create_certificate_types(): void
    {
        $this->actingAs($this->staff)
            ->get(route('certificate-types.create'))
            ->assertForbidden();

        $this->post(
            route('certificate-types.store'),
            $this->certificateData()
        )->assertForbidden();

        $this->assertDatabaseMissing('certificate_types', [
            'code' => 'QA-NEW',
        ]);
    }

    public function test_staff_cannot_update_certificate_types(): void
    {
        $this->actingAs($this->staff)
            ->get(
                route(
                    'certificate-types.edit',
                    $this->certificateType
                )
            )
            ->assertForbidden();

        $this->put(
            route(
                'certificate-types.update',
                $this->certificateType
            ),
            $this->certificateData([
                'name' => 'Unauthorized Update',
            ])
        )->assertForbidden();

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
            'name' => 'Existing Test Certificate',
        ]);
    }

    public function test_staff_cannot_delete_certificate_types(): void
    {
        $this->actingAs($this->staff)
            ->delete(
                route(
                    'certificate-types.destroy',
                    $this->certificateType
                )
            )
            ->assertForbidden();

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
        ]);
    }

    public function test_admin_can_create_valid_certificate_type(): void
    {
        $this->actingAs($this->admin)
            ->post(
                route('certificate-types.store'),
                $this->certificateData()
            )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_types', [
            'code' => 'QA-NEW',
            'name' => 'New Test Certificate',
            'fee' => 25,
            'is_active' => true,
        ]);
    }

    public function test_duplicate_certificate_code_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('certificate-types.create'))
            ->post(
                route('certificate-types.store'),
                $this->certificateData([
                    'code' => 'QA-EXISTING',
                ])
            )
            ->assertSessionHasErrors('code');

        $this->assertSame(
            1,
            CertificateType::query()
                ->where('code', 'QA-EXISTING')
                ->count()
        );

        $anotherType = CertificateType::query()->create(
            $this->certificateData()
        );

        $this->put(
            route('certificate-types.update', $anotherType),
            $this->certificateData([
                'code' => 'QA-EXISTING',
            ])
        )->assertSessionHasErrors('code');

        $this->assertDatabaseHas('certificate_types', [
            'id' => $anotherType->id,
            'code' => 'QA-NEW',
        ]);
    }

    public function test_negative_certificate_fee_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('certificate-types.create'))
            ->post(
                route('certificate-types.store'),
                $this->certificateData([
                    'fee' => -50,
                ])
            )
            ->assertSessionHasErrors('fee');

        $this->assertDatabaseMissing('certificate_types', [
            'code' => 'QA-NEW',
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->from(route('certificate-types.create'))
            ->post(route('certificate-types.store'), [])
            ->assertSessionHasErrors([
                'code',
                'name',
                'fee',
                'is_active',
            ]);
    }

    public function test_admin_can_update_certificate_type(): void
    {
        $this->actingAs($this->admin)
            ->put(
                route(
                    'certificate-types.update',
                    $this->certificateType
                ),
                $this->certificateData([
                    'code' => 'QA-EXISTING',
                    'name' => 'Updated Test Certificate',
                    'description' => 'Updated description.',
                    'fee' => 75,
                ])
            )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
            'code' => 'QA-EXISTING',
            'name' => 'Updated Test Certificate',
            'description' => 'Updated description.',
            'fee' => 75,
        ]);
    }

    public function test_admin_can_deactivate_and_reactivate_certificate_type(): void
    {
        $this->actingAs($this->admin)
            ->put(
                route(
                    'certificate-types.update',
                    $this->certificateType
                ),
                $this->certificateData([
                    'code' => 'QA-EXISTING',
                    'is_active' => false,
                ])
            )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
            'is_active' => false,
        ]);

        $this->put(
            route(
                'certificate-types.update',
                $this->certificateType
            ),
            $this->certificateData([
                'code' => 'QA-EXISTING',
                'is_active' => true,
            ])
        )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_delete_type_with_existing_requests(): void
    {
        $certificateRequest = $this->createCertificateRequest();

        $this->actingAs($this->admin)
            ->delete(
                route(
                    'certificate-types.destroy',
                    $this->certificateType
                )
            )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('certificate_types', [
            'id' => $this->certificateType->id,
        ]);

        $this->assertDatabaseHas('certificate_requests', [
            'id' => $certificateRequest->id,
            'certificate_type_id' => $this->certificateType->id,
        ]);

        $this->assertDatabaseMissing('staff_logs', [
            'action' => 'certificate_type.deleted',
            'subject_type' => CertificateType::class,
            'subject_id' => $this->certificateType->id,
        ]);
    }

    public function test_admin_can_delete_unused_certificate_type(): void
    {
        $this->actingAs($this->admin)
            ->delete(
                route(
                    'certificate-types.destroy',
                    $this->certificateType
                )
            )
            ->assertRedirect(route('certificate-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('certificate_types', [
            'id' => $this->certificateType->id,
        ]);
    }

    public function test_certificate_type_crud_activity_logs_are_generated(): void
    {
        $this->actingAs($this->admin)
            ->post(
                route('certificate-types.store'),
                $this->certificateData()
            )
            ->assertSessionHas('success');

        $record = CertificateType::query()
            ->where('code', 'QA-NEW')
            ->firstOrFail();

        $recordId = $record->id;

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->admin->id,
            'action' => 'certificate_type.created',
            'subject_type' => CertificateType::class,
            'subject_id' => $recordId,
        ]);

        $this->put(
            route('certificate-types.update', $record),
            $this->certificateData([
                'name' => 'Updated Log Test Certificate',
            ])
        )->assertSessionHas('success');

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->admin->id,
            'action' => 'certificate_type.updated',
            'subject_type' => CertificateType::class,
            'subject_id' => $recordId,
        ]);

        $this->delete(
            route('certificate-types.destroy', $record)
        )->assertSessionHas('success');

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->admin->id,
            'action' => 'certificate_type.deleted',
            'subject_type' => CertificateType::class,
            'subject_id' => $recordId,
        ]);

        $this->assertDatabaseMissing('certificate_types', [
            'id' => $recordId,
        ]);
    }
}
