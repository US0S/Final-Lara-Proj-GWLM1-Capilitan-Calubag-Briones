<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['code', 'name', 'sitio'])]
class Purok extends Model
{
    public function households(): HasMany
    {
        return $this->hasMany(Household::class);
    }

    public function residents(): HasManyThrough
    {
        return $this->hasManyThrough(Resident::class, Household::class);
    }
}
