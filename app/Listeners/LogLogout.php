<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Logout;

class LogLogout
{
    public function handle(Logout $event): void
    {
        if ($event->user instanceof User) {
            AuditLogger::record(
                $event->user,
                'logout',
                'authentication',
                'Signed out.',
            );
        }
    }
}
