<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SampleBarangayDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_accounts_and_sample_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('puroks', 10);
        $this->assertDatabaseCount('households', 200);
        $this->assertDatabaseCount('residents', 600);
        $this->assertDatabaseCount('certificate_types', 10);
        $this->assertDatabaseCount('certificate_requests', 100);
        $this->assertFalse(Schema::hasTable('payments'));
        $this->assertFalse(Schema::hasColumn('certificate_requests', 'or_number'));
        $this->assertTrue(Schema::hasTable('blotter_records'));
        $this->assertTrue(Schema::hasColumn('households', 'head_resident_id'));
        $this->assertDatabaseHas('users', [
            'email' => 'admin@barangay.local',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'staff@barangay.local',
            'role' => 'staff',
        ]);

        $this->actingAs(User::query()->where('role', 'admin')->firstOrFail())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('600')
            ->assertSee('Residents by Purok');
    }

    public function test_sample_data_seeder_can_be_rerun_without_duplicate_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(SampleBarangayDataSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('puroks', 10);
        $this->assertDatabaseCount('households', 200);
        $this->assertDatabaseCount('residents', 600);
        $this->assertDatabaseCount('certificate_types', 10);
        $this->assertDatabaseCount('certificate_requests', 100);
    }

    public function test_seeded_admin_and_staff_accounts_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin@barangay.local', 'staff@barangay.local'] as $email) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'BarangayDemo2026!',
            ])->assertRedirect(route('dashboard', absolute: false));

            $this->assertAuthenticatedAs(User::query()->where('email', $email)->firstOrFail());
            $this->post(route('logout'));
        }
    }

    public function test_admin_and_staff_workspace_routes_are_role_restricted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::query()->where('role', 'staff')->firstOrFail();

        $adminRoutes = [
            'dashboard' => 'Dashboard',
            'blotter.index' => 'Blotter',
            'admin.reports.index' => 'Certificate Request Report',
            'admin.logs.index' => 'Activity Logs',
            'settings.edit' => 'Account Settings',
        ];

        $this->actingAs($admin);

        foreach ($adminRoutes as $route => $label) {
            $response = $this->get(route($route));
            $response->assertOk()->assertSee($label);
            $response->assertSee('class="navigation-link is-active"', false);
            $response->assertSee('class="page-title">'.$label.'</h1>', false);
            if (in_array($route, ['blotter.index', 'dashboard'], true) === false) {
                $this->assertStringNotContainsString('<main class="workspace"></main>', $response->getContent());
            } elseif ($route !== 'dashboard') {
                $this->assertMatchesRegularExpression('/<main class="workspace">\s*<\/main>/', $response->getContent());
            }
        }

        $this->get(route('households.index'))->assertForbidden();
        $this->get(route('certificates.index'))->assertForbidden();

        $staffRoutes = [
            'dashboard' => 'Dashboard',
            'households.index' => 'Households',
            'certificates.index' => 'Certificate Requests',
            'blotter.index' => 'Blotter',
            'admin.reports.index' => 'Certificate Request Report',
            'settings.edit' => 'Account Settings',
        ];

        $this->actingAs($staff);

        foreach ($staffRoutes as $route => $label) {
            $response = $this->get(route($route));
            $response->assertOk()->assertSee($label);
            $response->assertSee('class="navigation-link is-active"', false);
            $response->assertSee('class="page-title">'.$label.'</h1>', false);
            if (in_array($route, ['blotter.index', 'dashboard'], true) === false) {
                $this->assertStringNotContainsString('<main class="workspace"></main>', $response->getContent());
            } elseif ($route !== 'dashboard') {
                $this->assertMatchesRegularExpression('/<main class="workspace">\s*<\/main>/', $response->getContent());
            }
            $response->assertDontSee('href="'.route('admin.staff.index').'"', false);
            $response->assertDontSee('href="'.route('admin.logs.index').'"', false);
        }

        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->get(route('admin.logs.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertOk();
    }

    public function test_root_redirects_to_login_or_the_signed_in_users_role_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::query()->where('role', 'staff')->firstOrFail();

        $this->get('/')->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($staff)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_guest_who_logs_in_from_root_lands_on_their_role_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => 'admin@barangay.local',
            'password' => 'BarangayDemo2026!',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk()->assertSee('Administrator');
    }

    public function test_login_page_emits_the_initial_page_format_expected_by_inertia_v3(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<script data-page="app" type="application/json">', false)
            ->assertSee('auth\\/Login', false)
            ->assertSee('<div id="app"></div>', false);
    }

    public function test_logout_action_from_navigation_uses_the_existing_post_logout_route(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false);

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }
}
