<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\StaffLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_a_valid_resident_with_photo_and_audit_log(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $household = $this->createHousehold();

        $response = $this->actingAs($staff)->post(route('residents.store'), $this->residentData($household) + [
            'photo' => $this->fakePng(),
        ]);

        $resident = Resident::query()
            ->where('household_id', $household->id)
            ->firstOrFail();
        $response->assertRedirect(route('residents.show', $resident));
        $this->assertMatchesRegularExpression('/^BB-\d{4}-\d{4}$/', $resident->resident_code);
        $this->assertSame($household->id, $resident->household_id);
        Storage::disk('public')->assertExists($resident->photo_path);
        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $staff->id,
            'action' => 'resident.created',
            'subject_id' => $resident->id,
        ]);
    }

    public function test_resident_update_replaces_the_photo_and_records_the_change(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $household = $this->createHousehold();
        $resident = $this->createResident($household);
        $oldPhotoPath = UploadedFile::fake()->createWithContent('old.png', $this->pngContents())
            ->storePublicly('residents', 'public');

        $resident->forceFill(['photo_path' => $oldPhotoPath])->save();

        $this->actingAs($staff)
            ->put(route('residents.update', $resident), $this->residentData($household, [
                'first_name' => 'Maria Elena',
                'photo' => $this->fakePng(),
            ]))
            ->assertRedirect(route('residents.show', $resident));

        $resident->refresh();
        $this->assertSame('Maria Elena', $resident->first_name);
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($resident->photo_path);
        $this->assertDatabaseHas('staff_logs', [
            'action' => 'resident.updated',
            'subject_id' => $resident->id,
        ]);
    }

    public function test_resident_list_filters_records_and_renders_the_registry(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $household = $this->createHousehold();
        $this->createResident($household, [
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'sex' => 'female',
            'birth_date' => '1980-04-02',
        ]);
        $this->createResident($household, [
            'first_name' => 'Luis',
            'last_name' => 'Reyes',
            'sex' => 'male',
            'birth_date' => '2010-03-01',
        ]);
        Cache::put('resident-registry.puroks', 'stale-invalid-cache-value', now()->addMinutes(30));

        $this->actingAs($staff)
            ->get(route('residents.index', ['search' => 'ana', 'sex' => 'female', 'age_min' => 30]))
            ->assertOk()
            ->assertSee('Ana')
            ->assertDontSee('Total registered')
            ->assertDontSee('Luis');
        $this->assertTrue(Cache::has('resident-registry.puroks.v2'));
        $this->assertCount(11, Cache::get('resident-registry.puroks.v2'));
        $this->assertContains(
            ['id' => $household->purok_id, 'name' => 'Test Purok'],
            Cache::get('resident-registry.puroks.v2'),
        );
    }

    public function test_resident_pagination_renders_compact_accessible_controls(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('residents.index'))
            ->assertOk()
            ->assertSee('class="pagination-nav"', false)
            ->assertSee('Showing')
            ->assertSee('Go to page 2')
            ->assertDontSee('w-5 h-5', false);
    }

    public function test_resident_name_validation_rejects_invalid_characters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $household = $this->createHousehold();

        $this->actingAs($staff)
            ->from(route('residents.create'))
            ->post(route('residents.store'), $this->residentData($household, [
                'first_name' => '<script>alert(1)</script>',
            ]))
            ->assertSessionHasErrors('first_name');

        $this->assertDatabaseMissing('residents', [
            'first_name' => '<script>alert(1)</script>',
        ]);
    }

    public function test_only_admin_can_delete_residents(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $resident = $this->createResident($this->createHousehold());

        $this->actingAs($staff)
            ->delete(route('residents.destroy', $resident))
            ->assertForbidden();
        $this->assertDatabaseHas('residents', ['id' => $resident->id]);

        $this->actingAs($admin)
            ->delete(route('residents.destroy', $resident))
            ->assertRedirect(route('residents.index'));
        $this->assertDatabaseMissing('residents', ['id' => $resident->id]);
        $this->assertSame('resident.deleted', StaffLog::query()->latest('id')->value('action'));
    }

    private function createHousehold(): Household
    {
        $purok = Purok::query()->create([
            'code' => 'TEST-01',
            'name' => 'Test Purok',
        ]);

        return Household::query()->create([
            'purok_id' => $purok->id,
            'household_code' => 'TEST-HH-0001',
            'house_number' => '12',
            'street' => 'Rizal Street',
        ]);
    }

    private function fakePng(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('resident.png', $this->pngContents());
    }

    private function pngContents(): string
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=',
            true,
        );

        if (! is_string($contents)) {
            throw new \RuntimeException('Test PNG could not be decoded.');
        }

        return $contents;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function residentData(Household $household, array $overrides = []): array
    {
        return array_replace([
            'household_id' => $household->id,
            'first_name' => 'Maria',
            'middle_name' => 'Clara',
            'last_name' => 'Santos',
            'suffix' => '',
            'sex' => 'female',
            'birth_date' => '1990-05-04',
            'birthplace' => 'Quezon City',
            'civil_status' => 'single',
            'citizenship' => 'Filipino',
            'religion' => 'Roman Catholic',
            'educational_attainment' => 'College',
            'is_registered_voter' => '1',
            'occupation' => 'Teacher',
            'sector' => '',
            'residency_status' => 'active',
            'profile_status' => 'active',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createResident(Household $household, array $overrides = []): Resident
    {
        $resident = Resident::query()->create($this->residentData($household, $overrides));
        $resident->forceFill([
            'resident_code' => sprintf('BB-%d-%04d', now()->year, $resident->id),
        ])->save();

        return $resident;
    }
}
