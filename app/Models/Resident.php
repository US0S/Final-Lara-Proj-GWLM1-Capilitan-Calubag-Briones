<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'resident_code',
    'household_id',
    'first_name',
    'middle_name',
    'last_name',
    'suffix',
    'sex',
    'birth_date',
    'civil_status',
    'birthplace',
    'citizenship',
    'religion',
    'educational_attainment',
    'is_registered_voter',
    'occupation',
    'sector',
    'residency_status',
    'profile_status',
    'photo_path',
])]
class Resident extends Model
{
    /**
     * @param  Builder<Resident>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Resident>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $like = "%{$search}%";
                $searchQuery
                    ->where('resident_code', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhereHas('household', function (Builder $householdQuery) use ($like): void {
                        $householdQuery
                            ->where('household_code', 'like', $like)
                            ->orWhereHas('purok', function (Builder $purokQuery) use ($like): void {
                                $purokQuery
                                    ->where('name', 'like', $like)
                                    ->orWhere('code', 'like', $like);
                            });
                    });
            });
        }

        foreach ([
            'sex',
            'civil_status',
            'citizenship',
            'religion',
            'educational_attainment',
            'occupation',
            'residency_status',
            'profile_status',
            'is_registered_voter',
        ] as $field) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['purok_id']) && $filters['purok_id'] !== '') {
            $query->whereHas(
                'household',
                fn (Builder $householdQuery) => $householdQuery->where('purok_id', $filters['purok_id']),
            );
        }

        if (isset($filters['age_min']) && $filters['age_min'] !== '') {
            $query->whereDate('birth_date', '<=', today()->subYears((int) $filters['age_min']));
        }

        if (isset($filters['age_max']) && $filters['age_max'] !== '') {
            $query->whereDate('birth_date', '>=', today()->subYears((int) $filters['age_max'] + 1)->addDay());
        }

        return $query;
    }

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
}
