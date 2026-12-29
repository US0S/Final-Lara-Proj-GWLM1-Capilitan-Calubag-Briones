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

    /**
     * @return HasMany<CertificateRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(CertificateRequest::class);
    }

    /**
     * @return HasMany<IssuedCertificate, $this>
     */
    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(IssuedCertificate::class);
    }

    /**
     * @return HasOne<CertificateTemplateSetting, $this>
     */
    public function templateSetting(): HasOne
    {
        return $this->hasOne(CertificateTemplateSetting::class);
    }

    /**
     * @return HasOne<CertificateTemplateDraft, $this>
     */
    public function templateDraft(): HasOne
    {
        return $this->hasOne(CertificateTemplateDraft::class);
    }

    /**
     * @return HasMany<CertificateTemplateVersion, $this>
     */
    public function templateVersions(): HasMany
    {
        return $this->hasMany(CertificateTemplateVersion::class);
    }
}
