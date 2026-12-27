<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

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
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Account created successfully. Please sign in with your new credentials.');

        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'email' => 'new.staff@example.com',
            'role' => 'staff',
        ]);
    }
}
