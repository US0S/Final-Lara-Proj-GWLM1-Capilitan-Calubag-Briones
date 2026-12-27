<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Login;

class LogSuccessfulLogin
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            AuditLogger::record(
                $event->user,
                'login',
                'authentication',
                'Signed in successfully.',
            );
        }
    }
}
