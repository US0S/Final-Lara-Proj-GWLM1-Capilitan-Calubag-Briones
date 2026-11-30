<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['purok_id', 'head_resident_id', 'household_code', 'house_number', 'street'])]
class Household extends Model
{
    /** @return BelongsTo<Purok, $this> */
    public function purok(): BelongsTo
    {
        return $this->belongsTo(Purok::class);
    }

    /** @return HasMany<Resident, $this> */
    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    /** @return BelongsTo<Resident, $this> */
    public function headResident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'head_resident_id');
    }
}
