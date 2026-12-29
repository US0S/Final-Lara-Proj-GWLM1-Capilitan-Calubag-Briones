<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'actor_id',
    'user_id',
    'action',
    'module',
    'status',
    'subject_type',
    'subject_id',
    'description',
])]
class StaffLog extends Model
{
    protected static function booted(): void
    {
        static::creating(function (StaffLog $log): void {
            $log->user_id ??= $log->actor_id;
            $log->actor_id ??= $log->user_id;
            $log->module ??= Str::before($log->action, '.');
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
