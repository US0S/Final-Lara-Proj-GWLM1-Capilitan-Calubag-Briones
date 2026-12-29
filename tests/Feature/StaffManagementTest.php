<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_staff_registry_and_account_forms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Staff Management')
            ->assertSee('Add account')
            ->assertSee('staff@barangay.local')
            ->assertSee('class="navigation-link is-active"', false);

        $this->get(route('admin.staff.create'))
            ->assertOk()
            ->assertSee('Create account')
            ->assertSee('New accounts are active by default.')
            ->assertDontSee('name="is_active"', false);
    }

    public function test_staff_cannot_access_any_staff_management_action(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::query()->where('role', 'staff')->firstOrFail();
        $otherAccount = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('admin.staff.index'))
            ->assertForbidden();
        $this->get(route('admin.staff.create'))->assertForbidden();
        $this->post(route('admin.staff.store'), [])->assertForbidden();
        $this->get(route('admin.staff.edit', $otherAccount))->assertForbidden();
        $this->put(route('admin.staff.update', $otherAccount), [])->assertForbidden();
        $this->delete(route('admin.staff.destroy', $otherAccount))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherAccount->id]);
    }

    public function test_admin_can_create_active_staff_and_administrator_accounts_with_personal_teams_and_logs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            ['name' => 'Liza Santos', 'email' => 'Liza.Santos@example.test', 'role' => 'staff'],
            ['name' => 'Ramon Cruz', 'email' => 'ramon.cruz@example.test', 'role' => 'admin'],
        ] as $account) {
            $this->post(route('admin.staff.store'), $account + [
                'password' => 'BarangayPass2026',
                'password_confirmation' => 'BarangayPass2026',
            ])->assertRedirect(route('admin.staff.index'));

            $created = User::query()->where('email', strtolower($account['email']))->firstOrFail();
            $this->assertSame($account['role'], $created->role);
            $this->assertTrue($created->is_active);
            $this->assertTrue(Hash::check('BarangayPass2026', $created->password));
            $this->assertNotNull($created->personalTeam());
            $this->assertDatabaseHas('staff_logs', [
                'actor_id' => $admin->id,
                'action' => 'staff.created',
                'subject_type' => User::class,
                'subject_id' => $created->id,
            ]);
        }

        $this->assertDatabaseCount('users', 4);
    }

    public function test_create_request_cannot_choose_an_inactive_initial_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.staff.create'))
            ->post(route('admin.staff.store'), [
                'name' => 'Inactive New Account',
                'email' => 'inactive@example.test',
                'role' => 'staff',
                'is_active' => false,
                'password' => 'BarangayPass2026',
                'password_confirmation' => 'BarangayPass2026',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseMissing('users', ['email' => 'inactive@example.test']);
    }

    public function test_admin_can_update_role_status_and_password_and_the_change_is_audited(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::factory()->create([
            'name' => 'Original Staff',
            'email' => 'original.staff@example.test',
            'password' => 'OriginalPass2026',
        ]);
        $originalHash = $staff->password;

        $this->actingAs($admin)
            ->put(route('admin.staff.update', $staff), [
                'name' => 'Updated Administrator',
                'email' => 'updated.admin@example.test',
                'role' => 'admin',
                'is_active' => '0',
                'password' => 'ChangedPass2026',
                'password_confirmation' => 'ChangedPass2026',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $staff->refresh();
        $this->assertSame('Updated Administrator', $staff->name);
        $this->assertSame('admin', $staff->role);
        $this->assertFalse($staff->is_active);
        $this->assertNotSame($originalHash, $staff->password);
        $this->assertTrue(Hash::check('ChangedPass2026', $staff->password));
        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $admin->id,
            'action' => 'staff.updated',
            'subject_id' => $staff->id,
        ]);

        $this->post(route('logout'));
        $this->assertGuest();
        $this->post(route('login'), [
            'email' => $staff->email,
            'password' => 'ChangedPass2026',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_blank_password_during_edit_preserves_the_existing_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::factory()->create(['password' => 'OriginalPass2026']);
        $originalHash = $staff->password;

        $this->actingAs($admin)
            ->put(route('admin.staff.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => 'staff',
                'is_active' => '1',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertSame($originalHash, $staff->fresh()->password);
    }

    public function test_admin_cannot_remove_their_own_access_or_delete_the_last_active_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.staff.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'staff',
                'is_active' => '0',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->delete(route('admin.staff.destroy', $admin))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_deactivated_user_sessions_are_ended_on_the_next_request(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff);
        $staff->forceFill(['is_active' => false])->save();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_delete_another_account_and_record_the_deletion(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $staff = User::factory()->create(['name' => 'Remove Me']);

        $this->actingAs($admin)
            ->delete(route('admin.staff.destroy', $staff))
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        $this->assertDatabaseHas('staff_logs', [
            'actor_id' => $admin->id,
            'action' => 'staff.deleted',
            'subject_type' => User::class,
            'subject_id' => $staff->id,
        ]);
    }
}
