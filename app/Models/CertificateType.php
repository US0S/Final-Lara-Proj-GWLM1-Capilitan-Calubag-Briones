<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CertificateType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CertificateRequest::class);
    }

    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(IssuedCertificate::class);
    }

    public function templateSetting(): HasOne
    {
        return $this->hasOne(CertificateTemplateSetting::class);
    }

    public function templateDraft(): HasOne
    {
        return $this->hasOne(CertificateTemplateDraft::class);
    }

    public function templateVersions(): HasMany
    {
        return $this->hasMany(CertificateTemplateVersion::class);
    }
}
