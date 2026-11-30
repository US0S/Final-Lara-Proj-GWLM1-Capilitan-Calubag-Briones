<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_records_for_each_core_table(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('puroks', 10);
        $this->assertDatabaseCount('households', 10);
        $this->assertDatabaseCount('residents', 20);
        $this->assertDatabaseCount('certificate_types', 10);
        $this->assertDatabaseCount('certificate_requests', 10);
        $this->assertDatabaseCount('payments', 10);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@barangay.local',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'staff@barangay.local',
            'role' => 'staff',
        ]);
    }

    public function test_seeded_admin_and_staff_accounts_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin@barangay.local', 'staff@barangay.local'] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->post(route('login'), [
                'email' => $email,
                'password' => 'BarangayDemo2026!',
            ])->assertRedirect(route('dashboard', absolute: false));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    public function test_admin_gate_and_middleware_allow_only_admins(): void
    {
        Route::delete('/_tests/admin-delete', fn () => response()->noContent())
            ->middleware('admin');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $staff = User::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('isAdmin'));
        $this->assertFalse(Gate::forUser($staff)->allows('isAdmin'));

        $this->actingAs($staff)->delete('/_tests/admin-delete')->assertForbidden();
        $this->actingAs($admin)->delete('/_tests/admin-delete')->assertNoContent();
    }

    public function test_public_registration_cannot_escalate_user_role(): void
    {
        $this->post(route('register'), [
            'name' => 'New Staff Member',
            'email' => 'new.staff@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.staff@example.com',
            'role' => 'staff',
        ]);
    }
}
