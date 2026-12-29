<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardCacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_creation_clears_both_dashboard_metric_caches(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $household = $this->createHousehold();
        $this->seedDashboardCaches();

        $this->actingAs($staff)
            ->post(route('residents.store'), [
                'household_id' => $household->id,
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'sex' => 'female',
                'birth_date' => '1990-05-04',
                'civil_status' => 'single',
                'citizenship' => 'Filipino',
                'is_registered_voter' => true,
                'residency_status' => 'active',
                'profile_status' => 'active',
            ])
            ->assertRedirect();

        $this->assertDashboardCachesAreClear();
    }

    public function test_resident_update_and_delete_clear_both_dashboard_metric_caches(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = $this->createResident($this->createHousehold()->id);

        $this->seedDashboardCaches();
        $this->actingAs($staff)
            ->put(route('residents.update', $resident), $this->residentData($resident->household_id, [
                'first_name' => 'Updated',
            ]))
            ->assertRedirect();
        $this->assertDashboardCachesAreClear();

        $this->seedDashboardCaches();
        $this->actingAs($admin)
            ->delete(route('residents.destroy', $resident))
            ->assertRedirect(route('residents.index'));
        $this->assertDashboardCachesAreClear();
    }

    public function test_staff_account_creation_clears_both_dashboard_metric_caches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->seedDashboardCaches();

        $this->actingAs($admin)
            ->post(route('admin.staff.store'), [
                'name' => 'New Barangay Staff',
                'email' => 'new.staff@example.test',
                'role' => 'staff',
                'password' => 'BarangayPass2026',
                'password_confirmation' => 'BarangayPass2026',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDashboardCachesAreClear();
    }

    public function test_staff_account_update_and_delete_clear_both_dashboard_metric_caches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($admin);

        $this->seedDashboardCaches();
        $this->put(route('admin.staff.update', $staff), [
            'name' => 'Updated Staff',
            'email' => $staff->email,
            'role' => 'staff',
            'is_active' => '0',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.staff.index'));
        $this->assertDashboardCachesAreClear();

        $this->seedDashboardCaches();
        $this->delete(route('admin.staff.destroy', $staff))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertDashboardCachesAreClear();
    }

    private function createHousehold(): Household
    {
        $purok = Purok::query()->create([
            'code' => 'P-01',
            'name' => 'Purok 1',
        ]);

        return Household::query()->create([
            'purok_id' => $purok->id,
            'household_code' => 'HH-0001',
            'house_number' => '12',
            'street' => 'Rizal Street',
        ]);
    }

    private function createResident(int $householdId): Resident
    {
        return Resident::query()->create($this->residentData($householdId));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function residentData(int $householdId, array $overrides = []): array
    {
        return array_replace([
            'household_id' => $householdId,
            'first_name' => 'Maria',
            'middle_name' => '',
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
            'occupation' => 'Teacher',
            'sector' => '',
            'residency_status' => 'active',
            'profile_status' => 'active',
        ], $overrides);
    }

    private function seedDashboardCaches(): void
    {
        Cache::put('dashboard.admin.metrics', ['stale' => true], now()->addHour());
        Cache::put('dashboard.staff.metrics', ['stale' => true], now()->addHour());
    }

    private function assertDashboardCachesAreClear(): void
    {
        $this->assertFalse(Cache::has('dashboard.admin.metrics'));
        $this->assertFalse(Cache::has('dashboard.staff.metrics'));
    }
}
