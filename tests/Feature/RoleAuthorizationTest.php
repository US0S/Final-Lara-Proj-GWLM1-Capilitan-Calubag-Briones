<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
