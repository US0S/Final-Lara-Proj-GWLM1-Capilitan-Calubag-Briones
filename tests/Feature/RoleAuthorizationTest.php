<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Household;
<<<<<<< HEAD
=======
use App\Models\Payment;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
<<<<<<< HEAD
use Illuminate\Support\Facades\Schema;
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_records_for_each_core_table(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('puroks', 10);
        $this->assertDatabaseCount('households', 200);
        $this->assertDatabaseCount('residents', 600);
        $this->assertDatabaseCount('certificate_types', 10);
        $this->assertDatabaseCount('certificate_requests', 100);
<<<<<<< HEAD
        $this->assertSame(
            930,
=======
        $this->assertDatabaseCount('payments', 70);
        $this->assertSame(
            1000,
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
            User::query()->count()
                + Purok::query()->count()
                + Household::query()->count()
                + Resident::query()->count()
                + CertificateType::query()->count()
<<<<<<< HEAD
                + CertificateRequest::query()->count(),
        );
        $this->assertFalse(Schema::hasTable('payments'));
        $this->assertFalse(Schema::hasColumn('certificate_requests', 'or_number'));
        $this->assertTrue(Schema::hasTable('blotter_records'));
        $this->assertTrue(Schema::hasColumn('households', 'head_resident_id'));
=======
                + CertificateRequest::query()->count()
                + Payment::query()->count(),
        );
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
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
<<<<<<< HEAD
=======
            $user = User::query()->where('email', $email)->firstOrFail();

>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'BarangayDemo2026!',
            ])->assertRedirect(route('dashboard', absolute: false));

<<<<<<< HEAD
            $this->assertAuthenticatedAs(User::query()->where('email', $email)->firstOrFail());
            $this->post(route('logout'));
        }
    }

    public function test_admin_and_staff_shell_routes_are_role_restricted_and_content_is_empty(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::query()->where('role', 'staff')->firstOrFail();

        $adminRoutes = [
            'dashboard' => 'Dashboard',
            'admin.staff.index' => 'Staff',
            'residents.index' => 'Resident',
            'blotter.index' => 'Blotter',
            'admin.reports.index' => 'Report',
            'admin.logs.index' => 'Log',
            'settings.edit' => 'Account Settings',
        ];

        $this->actingAs($admin);

        foreach ($adminRoutes as $route => $label) {
            $response = $this->get(route($route));
            $response->assertOk()->assertSee($label);
            $response->assertSee('class="navigation-link is-active"', false);
            $response->assertSee('class="page-title">'.$label.'</h1>', false);
            $this->assertMatchesRegularExpression('/<main class="workspace">\s*<\/main>/', $response->getContent());
        }

        $this->get(route('households.index'))->assertForbidden();
        $this->get(route('certificates.index'))->assertForbidden();

        $staffRoutes = [
            'dashboard' => 'Dashboard',
            'residents.index' => 'Resident',
            'households.index' => 'Households',
            'certificates.index' => 'Certificate Requests',
            'blotter.index' => 'Blotter',
            'settings.edit' => 'Account Settings',
        ];

        $this->actingAs($staff);

        foreach ($staffRoutes as $route => $label) {
            $response = $this->get(route($route));
            $response->assertOk()->assertSee($label);
            $response->assertSee('class="navigation-link is-active"', false);
            $response->assertSee('class="page-title">'.$label.'</h1>', false);
            $this->assertMatchesRegularExpression('/<main class="workspace">\s*<\/main>/', $response->getContent());
            $response->assertDontSee('href="'.route('admin.staff.index').'"', false);
            $response->assertDontSee('href="'.route('admin.logs.index').'"', false);
            $response->assertDontSee('href="'.route('admin.reports.index').'"', false);
        }

        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->get(route('admin.logs.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertForbidden();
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
=======
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
}
