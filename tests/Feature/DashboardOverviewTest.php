<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Household;
use App\Models\PasswordResetRequest;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_role_aware_metrics_and_global_delete_modal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $resident = $this->createResident();
        $certificateType = CertificateType::query()->create([
            'code' => 'RES',
            'name' => 'Residency Certificate',
            'fee' => 50,
            'is_active' => true,
        ]);

        CertificateRequest::query()->create([
            'control_number' => 'CR-0001',
            'resident_id' => $resident->id,
            'certificate_type_id' => $certificateType->id,
            'purpose' => 'Employment',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        PasswordResetRequest::query()->create([
            'user_id' => $staff->id,
            'email' => $staff->email,
            'reason' => 'Forgot password',
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);

        StaffLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'resident.created',
            'subject_type' => Resident::class,
            'subject_id' => $resident->id,
            'description' => 'Created a resident record.',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administrative overview')
            ->assertSee('Total Residents')
            ->assertSee('Pending Certificate Requests')
            ->assertSee('Pending Password Reset Requests')
            ->assertSee('Total Staff Accounts')
            ->assertSee('Residents by Purok')
            ->assertSee('Certificate Requests by Status')
            ->assertSee('Created a resident record.')
            ->assertSee($staff->email)
            ->assertSee('data-delete-dialog', false);

        $this->assertTrue(Cache::has('dashboard.admin.metrics'));
    }

    public function test_staff_dashboard_omits_admin_only_data_and_delete_modal(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->createResident(voter: true);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Barangay operations overview')
            ->assertSee('Registered Voters')
            ->assertSee('Residents by Purok')
            ->assertDontSee('Pending Password Reset Requests')
            ->assertDontSee('Administrative overview')
            ->assertDontSee('data-delete-dialog', false);

        $this->assertTrue(Cache::has('dashboard.staff.metrics'));
    }

    public function test_shared_flash_alerts_render_once_and_blank_shells_remain_blank(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->withSession(['success' => 'Dashboard test notice'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard test notice')
            ->assertSee('role="status"', false);
    }

    public function test_deferred_workspace_shells_keep_their_main_content_blank(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $response = $this->actingAs($staff)->get(route('households.index'))->assertOk();
        $this->assertStringNotContainsString('dashboard-welcome', $response->getContent());
        $this->assertSame('', $this->mainContent($response->getContent()));
    }

    private function createResident(bool $voter = false): Resident
    {
        $purok = Purok::query()->create([
            'code' => 'P-01',
            'name' => 'Purok 1',
        ]);
        $household = Household::query()->create([
            'purok_id' => $purok->id,
            'household_code' => 'HH-0001',
            'house_number' => '12',
            'street' => 'Rizal Street',
        ]);

        return Resident::query()->create([
            'household_id' => $household->id,
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'sex' => 'female',
            'birth_date' => '1990-05-04',
            'is_registered_voter' => $voter,
            'residency_status' => 'active',
        ]);
    }

    private function mainContent(string $html): string
    {
        preg_match('/<main class="workspace">(.*?)<\\/main>/s', $html, $matches);

        return trim($matches[1] ?? '');
    }
}
