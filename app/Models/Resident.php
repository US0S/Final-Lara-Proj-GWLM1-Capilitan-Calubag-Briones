<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'household_id',
    'first_name',
    'middle_name',
    'last_name',
    'suffix',
    'sex',
    'birth_date',
    'civil_status',
    'is_registered_voter',
    'occupation',
    'sector',
    'residency_status',
])]
class Resident extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_registered_voter' => 'boolean',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return HasMany<CertificateRequest, $this> */
    public function certificateRequests(): HasMany
    {
        return $this->hasMany(CertificateRequest::class);
    }
<<<<<<< HEAD

    /** @return HasMany<BlotterRecord, $this> */
    public function filedBlotterRecords(): HasMany
    {
        return $this->hasMany(BlotterRecord::class, 'complainant_id');
    }

    /** @return HasMany<BlotterRecord, $this> */
    public function blotterRecordsAsRespondent(): HasMany
    {
        return $this->hasMany(BlotterRecord::class, 'respondent_id');
    }
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
}
