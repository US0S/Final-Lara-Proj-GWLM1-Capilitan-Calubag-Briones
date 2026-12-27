<?php

namespace Tests\Feature;

use App\Models\StaffLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberThreeModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_filter_and_print_certificate_request_reports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('email', 'staff@barangay.local')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('admin.reports.index', [
                'date_from' => today()->subDays(40)->toDateString(),
                'date_to' => today()->subDays(20)->toDateString(),
                'status' => 'pending',
                'search' => 'CERT-2026-0071',
            ]))
            ->assertOk()
            ->assertSee('CERT-2026-0071')
            ->assertSee('Certificate Request Report')
            ->assertDontSee('CERT-2026-0070');

        $this->get(route('admin.reports.index', [
            'date_from' => today()->toDateString(),
            'date_to' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('date_to');

        $this->assertDatabaseCount('staff_logs', 0);

        $this->actingAs($staff)
            ->post(route('admin.reports.print'))
            ->assertNoContent();

        $this->assertDatabaseHas('staff_logs', [
            'user_id' => $staff->id,
            'action' => 'printed',
            'module' => 'reports',
        ]);

        $this->assertDatabaseCount('staff_logs', 1);
    }

    public function test_staff_can_manage_logs_but_only_admin_can_delete_them(): void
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

        $this->actingAs($staff)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Staff Activity Logs');

        $this->post(route('admin.logs.store'), $payload)
            ->assertRedirect();
        $log = StaffLog::query()->where('action', 'reviewed')->firstOrFail();

        $this->put(route('admin.logs.update', $log), array_merge($payload, ['status' => 'failed']))
            ->assertRedirect(route('admin.logs.show', $log))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('staff_logs', ['id' => $log->id, 'status' => 'failed']);

        $this->delete(route('admin.logs.destroy', $log))->assertForbidden();
        $this->assertDatabaseHas('staff_logs', ['id' => $log->id]);

        $this->actingAs($admin)
            ->delete(route('admin.logs.destroy', $log))
            ->assertRedirect(route('admin.logs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('staff_logs', ['id' => $log->id]);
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
    }
}
