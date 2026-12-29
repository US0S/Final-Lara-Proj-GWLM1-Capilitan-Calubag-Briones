<?php

use App\Models\StaffLog;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('authenticated users visiting the login page are sent to the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});

test('dashboard layout uses a cache-busted stylesheet URL', function () {
    $response = $this->actingAs(User::factory()->create())
        ->get(route('dashboard'));

    $response->assertOk()
        ->assertSee(
            asset('css/layout.css').'?v='.filemtime(public_path('css/layout.css')),
            false,
        );
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('staff_logs', [
        'user_id' => $user->id,
        'action' => 'login',
        'module' => 'authentication',
        'status' => 'success',
        'description' => 'Signed in.',
    ]);
    $this->assertSame(1, StaffLog::query()
        ->where('user_id', $user->id)
        ->where('action', 'login')
        ->count());
});

test('inertia login performs a full-page navigation to the blade dashboard', function () {
    $user = User::factory()->create();

    $this->withHeaders(['X-Inertia' => 'true'])
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('dashboard'));
});

test('users who select remember me are remembered after login', function () {
    $user = User::factory()->create(['remember_token' => null]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertNotNull($user->fresh()->remember_token);
    $this->assertTrue(
        collect($response->headers->getCookies())
            ->contains(fn ($cookie): bool => str_starts_with(
                $cookie->getName(),
                'remember_web_',
            )),
    );
});

test('login attempts are limited to five per minute', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => 'missing@example.test',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
    $this->assertDatabaseHas('staff_logs', [
        'user_id' => $user->id,
        'action' => 'logout',
        'module' => 'authentication',
    ]);
});
