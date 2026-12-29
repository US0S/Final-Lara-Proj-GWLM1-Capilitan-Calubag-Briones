<?php

namespace Tests\Feature;

use App\Models\StaffLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StaffLogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberThreeModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_and_print_certificate_request_reports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(StaffLogSeeder::class);
        $admin = User::query()->where('email', 'admin@barangay.local')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'date_from' => today()->subDays(40)->toDateString(),
                'date_to' => today()->subDays(20)->toDateString(),
                'status' => 'pending',
                'search' => 'CERT-2026-0071',
            ]))
            ->assertOk()
            ->assertSee('CERT-2026-0071')
            ->assertSee('Certificate Request Report')
            ->assertDontSee('Total filtered requests')
            ->assertDontSee('CERT-2026-0070');

        $this->get(route('admin.reports.index', [
            'date_from' => today()->toDateString(),
            'date_to' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('date_to');

        $this->assertDatabaseCount('staff_logs', 10);

        $this->actingAs($admin)
            ->post(route('admin.reports.print'))
            ->assertNoContent();

        $this->assertDatabaseHas('staff_logs', [
            'user_id' => $admin->id,
            'action' => 'printed',
            'module' => 'reports',
        ]);
    }

    public function test_activity_logs_are_visible_and_manageable_only_by_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('email', 'staff@barangay.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@barangay.local')->firstOrFail();

        $payload = [
            'user_id' => $staff->id,
            'action' => 'reviewed',
            'module' => 'resident_registry',
            'status' => 'success',
            'description' => 'Reviewed resident record BB-2026-0010.',
        ];
        $log = StaffLog::query()->create($payload + [
            'actor_id' => $admin->id,
            'subject_type' => 'resident_registry',
        ]);

        $this->actingAs($staff)
            ->get(route('admin.logs.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Staff Activity Logs')
            ->assertDontSee('<th scope="col">Module</th>', false)
            ->assertSee(route('admin.logs.show', $log), false)
            ->assertDontSee('>Edit</a>', false)
            ->assertDontSee('>Delete</a>', false)
            ->assertDontSee('data-delete-trigger', false);

        $this->get('/logs/create')->assertNotFound();
        $this->post('/logs', $payload)->assertStatus(405);

        $this->get(route('admin.logs.show', $log))
            ->assertOk()
            ->assertDontSee('<dt>Module</dt>', false)
            ->assertDontSee('Edit entry');
        $this->get('/logs/'.$log->id.'/edit')->assertNotFound();
        $this->put('/logs/'.$log->id, $payload)->assertStatus(405);

        $this->delete('/logs/'.$log->id)->assertStatus(405);
        $this->assertDatabaseHas('staff_logs', ['id' => $log->id]);
    }

    public function test_users_can_update_own_profile_and_change_password_with_current_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('email', 'staff@barangay.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@barangay.local')->firstOrFail();

        $this->actingAs($staff)
            ->from(route('settings.edit'))
            ->patch(route('account-settings.profile.update'), [
                'name' => 'Barangay Staff',
                'email' => $admin->email,
            ])
            ->assertSessionHasErrors('email');

        $this->patch(route('account-settings.profile.update'), [
            'name' => 'Updated Barangay Staff',
            'email' => $staff->email,
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->put(route('account-settings.password.update'), [
            'current_password' => 'incorrect-password',
            'password' => 'NewBarangayPass2026!',
            'password_confirmation' => 'NewBarangayPass2026!',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('account-settings.password.update'), [
            'current_password' => 'BarangayDemo2026!',
            'password' => 'NewBarangayPass2026!',
            'password_confirmation' => 'NewBarangayPass2026!',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Updated Barangay Staff', $staff->fresh()->name);
        $this->assertTrue(Hash::check('NewBarangayPass2026!', $staff->fresh()->password));
    }

    public function test_report_and_settings_pages_require_authentication(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->get(route('admin.logs.index'))->assertRedirect(route('login'));
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
    }

    public function test_failed_sign_in_is_recorded_as_a_failed_authentication_log(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('staff_logs', [
            'user_id' => $user->id,
            'action' => 'failed_login',
            'module' => 'authentication',
            'status' => 'failed',
            'description' => 'A sign-in attempt failed.',
        ]);
        $this->assertSame(1, StaffLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'failed_login')
            ->count());

        $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Failed Login')
            ->assertSee('Failed');
    }
}
