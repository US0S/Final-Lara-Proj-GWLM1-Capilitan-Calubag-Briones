<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'control_number',
    'resident_id',
    'certificate_type_id',
    'required_fee',
    'processed_by',
    'purpose',
    'status',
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
            'required_fee' => 'decimal:2',
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CertificateRequest $request) {
            if ($request->required_fee === null) {
                $request->required_fee = CertificateType::query()
                    ->findOrFail($request->certificate_type_id)
                    ->fee;
            }
        });
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /**
     * @return BelongsTo<CertificateType, $this>
     */
    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<IssuedCertificate, $this>
     */
    public function issuedCertificate(): HasOne
    {
        return $this->hasOne(IssuedCertificate::class);
    }
}
