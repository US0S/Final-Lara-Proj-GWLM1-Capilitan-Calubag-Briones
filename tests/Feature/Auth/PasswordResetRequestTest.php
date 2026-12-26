<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('forgot password page renders its feedback region and separate sign-in action', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('id="password-reset-feedback"', false)
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee('name="from" value="password-reset"', false);
});

test('valid reset-link requests return JSON and send the reset notification', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'staff@barangay.local']);

    $this->postJson(route('password.email'), ['email' => $user->email])
        ->assertOk()
        ->assertJsonStructure(['message']);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('invalid reset-link emails return a validation error', function () {
    $this->postJson(route('password.email'), ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('reset-link requests are limited to five per minute', function () {
    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('password.email'), [
            'email' => "missing{$attempt}@example.test",
        ])->assertUnprocessable();
    }

    $this->postJson(route('password.email'), [
        'email' => 'missing-six@example.test',
    ])->assertStatus(429);
});
