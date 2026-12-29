<?php

namespace App\Services;

use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function record(
        User $user,
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        string $status = 'success',
    ): StaffLog {
        return StaffLog::query()->create([
            'actor_id' => $user->getKey(),
            'user_id' => $user->getKey(),
            'action' => $action,
            'module' => $module,
            'status' => $status,
            'subject_type' => $subject?->getMorphClass() ?? $module,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
        ]);
    }
}
