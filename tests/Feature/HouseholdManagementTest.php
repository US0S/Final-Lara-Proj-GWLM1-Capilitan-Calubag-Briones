<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseholdManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Purok $purok;

    private Household $household;

    private Household $emptyHousehold;

    private Resident $resident;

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

        $this->purok = Purok::query()->create([
            'code' => 'P-01',
            'name' => 'Purok 1',
        ]);

        $this->household = Household::query()->create([
            'purok_id' => $this->purok->id,
            'household_code' => 'HH-TEST-0001',
            'house_number' => '12',
            'street' => 'Test Street',
        ]);

        $this->emptyHousehold = Household::query()->create([
            'purok_id' => $this->purok->id,
            'household_code' => 'HH-TEST-0002',
            'house_number' => '13',
            'street' => 'Test Street',
        ]);

        $this->resident = Resident::query()->create([
            'household_id' => $this->household->id,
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

        $this->resident->forceFill([
            'resident_code' => sprintf(
                'BB-%d-%04d',
                now()->year,
                $this->resident->id
            ),
        ])->save();
    }

    private function householdData(array $overrides = []): array
    {
        return array_replace([
            'purok_id' => $this->purok->id,
            'household_code' => 'HH-TEST-0003',
            'house_number' => '14',
            'street' => 'Verification Street',
            'head_resident_id' => null,
        ], $overrides);
    }

    public function test_guest_cannot_access_households(): void
    {
        $this->get(route('households.index'))
            ->assertRedirect(route('login'));

        $this->post(
            route('households.store'),
            $this->householdData()
        )->assertRedirect(route('login'));

        $this->assertDatabaseCount('households', 2);
    }

    public function test_inactive_staff_cannot_access_households(): void
    {
        $this->staff->forceFill([
            'is_active' => false,
        ])->save();

        $this->actingAs($this->staff)
            ->get(route('households.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'This account has been deactivated. Contact an administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_staff_can_create_valid_household(): void
    {
        $response = $this->actingAs($this->staff)
            ->post(
                route('households.store'),
                $this->householdData()
            );

        $record = Household::query()
            ->where('household_code', 'HH-TEST-0003')
            ->firstOrFail();

        $response
            ->assertRedirect(route('households.show', $record))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('households', [
            'household_code' => 'HH-TEST-0003',
            'purok_id' => $this->purok->id,
            'house_number' => '14',
        ]);

        $this->assertDatabaseCount('households', 3);
    }

    public function test_duplicate_household_code_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('households.create'))
            ->post(
                route('households.store'),
                $this->householdData([
                    'household_code' => 'HH-TEST-0001',
                ])
            )
            ->assertSessionHasErrors('household_code');

        $this->assertDatabaseCount('households', 2);
    }

    public function test_nonexistent_purok_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('households.create'))
            ->post(
                route('households.store'),
                $this->householdData([
                    'purok_id' => 999999,
                ])
            )
            ->assertSessionHasErrors('purok_id');

        $this->assertDatabaseCount('households', 2);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->staff)
            ->from(route('households.create'))
            ->post(route('households.store'), [])
            ->assertSessionHasErrors([
                'purok_id',
                'household_code',
                'house_number',
            ]);

        $this->assertDatabaseCount('households', 2);
    }

    public function test_staff_can_update_household(): void
    {
        $this->actingAs($this->staff)
            ->put(
                route('households.update', $this->household),
                $this->householdData([
                    'household_code' => 'HH-TEST-0001',
                    'house_number' => '99',
                    'street' => 'Updated Street',
                ])
            )
            ->assertRedirect(
                route('households.show', $this->household)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseHas('households', [
            'id' => $this->household->id,
            'household_code' => 'HH-TEST-0001',
            'house_number' => '99',
            'street' => 'Updated Street',
        ]);
    }

    public function test_valid_household_head_assignment_succeeds(): void
    {
        $this->actingAs($this->staff)
            ->put(
                route('households.update', $this->household),
                $this->householdData([
                    'household_code' => 'HH-TEST-0001',
                    'head_resident_id' => $this->resident->id,
                ])
            )
            ->assertRedirect(
                route('households.show', $this->household)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseHas('households', [
            'id' => $this->household->id,
            'head_resident_id' => $this->resident->id,
        ]);
    }

    public function test_cross_household_head_assignment_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(
                route('households.edit', $this->emptyHousehold)
            )
            ->put(
                route('households.update', $this->emptyHousehold),
                $this->householdData([
                    'household_code' => 'HH-TEST-0002',
                    'head_resident_id' => $this->resident->id,
                ])
            )
            ->assertSessionHasErrors('head_resident_id');

        $this->assertDatabaseHas('households', [
            'id' => $this->emptyHousehold->id,
            'head_resident_id' => null,
        ]);
    }

    public function test_staff_cannot_directly_delete_household(): void
    {
        $this->actingAs($this->staff)
            ->delete(
                route('households.destroy', $this->emptyHousehold)
            )
            ->assertForbidden();

        $this->assertDatabaseHas('households', [
            'id' => $this->emptyHousehold->id,
        ]);
    }

    public function test_admin_cannot_delete_occupied_household(): void
    {
        $this->actingAs($this->admin)
            ->delete(
                route('households.destroy', $this->household)
            )
            ->assertRedirect(route('households.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('households', [
            'id' => $this->household->id,
        ]);

        $this->assertDatabaseHas('residents', [
            'id' => $this->resident->id,
            'household_id' => $this->household->id,
        ]);

        $this->assertDatabaseMissing('staff_logs', [
            'action' => 'household.deleted',
            'subject_type' => Household::class,
            'subject_id' => $this->household->id,
        ]);
    }

    public function test_admin_can_delete_empty_household(): void
    {
        $this->actingAs($this->admin)
            ->delete(
                route('households.destroy', $this->emptyHousehold)
            )
            ->assertRedirect(route('households.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('households', [
            'id' => $this->emptyHousehold->id,
        ]);

        $this->assertDatabaseCount('households', 1);
    }

    public function test_household_crud_activity_logs_are_generated(): void
    {
        $this->actingAs($this->staff)
            ->post(
                route('households.store'),
                $this->householdData()
            )
            ->assertSessionHas('success');

        $record = Household::query()
            ->where('household_code', 'HH-TEST-0003')
            ->firstOrFail();

        $recordId = $record->id;

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->staff->id,
            'action' => 'household.created',
            'subject_type' => Household::class,
            'subject_id' => $recordId,
        ]);

        $this->actingAs($this->staff)
            ->put(
                route('households.update', $record),
                $this->householdData([
                    'street' => 'Updated Verification Street',
                ])
            )
            ->assertSessionHas('success');

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->staff->id,
            'action' => 'household.updated',
            'subject_type' => Household::class,
            'subject_id' => $recordId,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('households.destroy', $record))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $this->admin->id,
            'action' => 'household.deleted',
            'subject_type' => Household::class,
            'subject_id' => $recordId,
        ]);

        $this->assertDatabaseMissing('households', [
            'id' => $recordId,
        ]);
    }
}
