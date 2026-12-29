<?php

namespace Tests\Feature;

use App\Models\BlotterRecord;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlotterManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Resident $complainant;

    private Resident $respondent;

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

        $purok = Purok::query()
            ->where('code', 'P-01')
            ->firstOrFail();

        $household = Household::query()->create([
            'purok_id' => $purok->id,
            'household_code' => 'HH-TEST-0001',
            'house_number' => '12',
            'street' => 'Test Street',
        ]);

        $this->complainant = $this->createResident(
            $household,
            'Maria',
            'Santos',
            'female'
        );

        $this->respondent = $this->createResident(
            $household,
            'Juan',
            'Reyes',
            'male'
        );
    }

    private function createResident(
        Household $household,
        string $firstName,
        string $lastName,
        string $sex
    ): Resident {
        $resident = Resident::query()->create([
            'household_id' => $household->id,
            'first_name' => $firstName,
            'middle_name' => 'Test',
            'last_name' => $lastName,
            'suffix' => '',
            'sex' => $sex,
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

        return $resident;
    }

    private function blotterData(array $overrides = []): array
    {
        return array_replace([
            'complainant_id' => $this->complainant->id,
            'respondent_id' => $this->respondent->id,
            'incident_date' => now()->toDateString(),
            'incident_time' => '10:30',
            'location' => 'Purok 1',
            'incident_description' => 'Test neighborhood dispute.',
            'action_taken' => null,
            'status' => 'open',
        ], $overrides);
    }

    private function createBlotter(
        string $status = 'open'
    ): BlotterRecord {
        return BlotterRecord::query()->create(
            $this->blotterData([
                'blotter_number' => 'BB-BLT-TEST-0001',
                'recorded_by' => $this->staff->id,
                'status' => $status,
                'action_taken' => $status === 'open'
                    ? null
                    : 'Test action recorded.',
            ])
        );
    }

    public function test_guest_cannot_access_blotter(): void
    {
        $this->get(route('blotter.index'))
            ->assertRedirect(route('login'));

        $this->post(
            route('blotter.store'),
            $this->blotterData()
        )->assertRedirect(route('login'));

        $this->assertDatabaseCount('blotter_records', 0);
    }

    public function test_inactive_staff_cannot_access_blotter(): void
    {
        $this->staff->forceFill([
            'is_active' => false,
        ])->save();

        $this->actingAs($this->staff)
            ->get(route('blotter.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'This account has been deactivated. Contact an administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_blotter_index_hides_summary_cards_and_keeps_record_filters(): void
    {
        $this->actingAs($this->staff)
            ->get(route('blotter.index'))
            ->assertOk()
            ->assertSee('Search records')
            ->assertDontSee('Total Records')
            ->assertDontSee('Open Cases')
            ->assertDontSee('Ongoing Cases')
            ->assertDontSee('Settled Cases')
            ->assertDontSee('Referred Cases');
    }

    public function test_staff_cannot_delete_blotter_directly(): void
    {
        $record = $this->createBlotter();

        $this->actingAs($this->staff)
            ->delete(route('blotter.destroy', $record))
            ->assertForbidden();

        $this->assertDatabaseHas('blotter_records', [
            'id' => $record->id,
        ]);
    }

    public function test_admin_cannot_delete_finalized_blotter(): void
    {
        $record = $this->createBlotter('settled');

        $this->actingAs($this->admin)
            ->delete(route('blotter.destroy', $record))
            ->assertRedirect(route('blotter.show', $record));

        $this->assertDatabaseHas('blotter_records', [
            'id' => $record->id,
            'status' => 'settled',
        ]);
    }

    public function test_finalized_blotter_cannot_be_modified(): void
    {
        $record = $this->createBlotter('settled');

        foreach ([$this->staff, $this->admin] as $user) {
            $this->actingAs($user)
                ->from(route('blotter.show', $record))
                ->put(
                    route('blotter.update', $record),
                    $this->blotterData([
                        'location' => 'Unauthorized change',
                        'status' => 'settled',
                        'action_taken' => 'Modified action.',
                    ])
                )
                ->assertSessionHasErrors();
        }

        $this->assertDatabaseHas('blotter_records', [
            'id' => $record->id,
            'location' => 'Purok 1',
            'status' => 'settled',
            'action_taken' => 'Test action recorded.',
        ]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $record = $this->createBlotter('ongoing');

        $this->actingAs($this->staff)
            ->from(route('blotter.edit', $record))
            ->put(
                route('blotter.update', $record),
                $this->blotterData([
                    'status' => 'open',
                ])
            )
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('blotter_records', [
            'id' => $record->id,
            'status' => 'ongoing',
        ]);
    }

    public function test_same_resident_cannot_be_both_parties(): void
    {
        $this->actingAs($this->staff)
            ->from(route('blotter.create'))
            ->post(
                route('blotter.store'),
                $this->blotterData([
                    'respondent_id' => $this->complainant->id,
                ])
            )
            ->assertSessionHasErrors('respondent_id');

        $this->assertDatabaseCount('blotter_records', 0);
    }

    public function test_future_incident_date_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('blotter.create'))
            ->post(
                route('blotter.store'),
                $this->blotterData([
                    'incident_date' => now()
                        ->addDay()
                        ->toDateString(),
                ])
            )
            ->assertSessionHasErrors('incident_date');

        $this->assertDatabaseCount('blotter_records', 0);
    }

    public function test_nonexistent_resident_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('blotter.create'))
            ->post(
                route('blotter.store'),
                $this->blotterData([
                    'respondent_id' => 999999,
                ])
            )
            ->assertSessionHasErrors('respondent_id');

        $this->assertDatabaseCount('blotter_records', 0);
    }

    public function test_ongoing_status_requires_recorded_action(): void
    {
        $record = $this->createBlotter();

        $this->actingAs($this->staff)
            ->from(route('blotter.edit', $record))
            ->put(
                route('blotter.update', $record),
                $this->blotterData([
                    'status' => 'ongoing',
                    'action_taken' => null,
                ])
            )
            ->assertSessionHasErrors('action_taken');

        $this->assertDatabaseHas('blotter_records', [
            'id' => $record->id,
            'status' => 'open',
        ]);
    }
}
