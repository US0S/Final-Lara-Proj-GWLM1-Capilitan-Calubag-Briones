<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'blotter_number',
    'complainant_id',
    'respondent_id',
    'recorded_by',
    'incident_date',
    'incident_time',
    'location',
    'incident_description',
    'action_taken',
    'status',
])]
class BlotterRecord extends Model
{
    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function complainant(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'complainant_id');
    }

    /** @return BelongsTo<Resident, $this> */
    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'respondent_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
