<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'fee', 'is_active'])]
class CertificateType extends Model
{
    protected function casts(): array
    {
        return [
            'fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<CertificateRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(CertificateRequest::class);
    }
}
