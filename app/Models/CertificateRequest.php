<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
<<<<<<< HEAD
=======
use Illuminate\Database\Eloquent\Relations\HasMany;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553

#[Fillable([
    'control_number',
    'resident_id',
    'certificate_type_id',
    'processed_by',
    'purpose',
    'status',
<<<<<<< HEAD
=======
    'or_number',
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    'requested_at',
    'processed_at',
    'released_at',
    'remarks',
])]
class CertificateRequest extends Model
{
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<CertificateType, $this> */
    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
<<<<<<< HEAD
=======

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
}
