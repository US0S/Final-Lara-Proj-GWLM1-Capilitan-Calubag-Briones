<?php

namespace App\Listeners;

use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    public function handle(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $email = $event->credentials['email'] ?? null;

        if ($user === null && is_string($email) && $email !== '') {
            $user = User::query()->where('email', $email)->first();
        }

        StaffLog::query()->create([
            'actor_id' => $user?->getKey(),
            'user_id' => $user?->getKey(),
            'action' => 'failed_login',
            'module' => 'authentication',
            'status' => 'failed',
            'subject_type' => 'authentication',
            'description' => 'A sign-in attempt failed.',
        ]);
    }
}
