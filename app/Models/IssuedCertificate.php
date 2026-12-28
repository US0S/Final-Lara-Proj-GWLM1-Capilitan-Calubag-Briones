<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $data_snapshot
 * @property array<string, mixed>|null $template_snapshot
 * @property array<string, mixed>|null $custom_fields
 */
#[Fillable([
    'certificate_request_id',
    'resident_id',
    'certificate_type_id',
    'issued_by',
    'certificate_number',
    'template_code',
    'template_version',
    'data_snapshot',
    'template_snapshot',
    'custom_fields',
    'pdf_path',
    'issued_at',
])]
class IssuedCertificate extends Model
{
    protected function casts(): array
    {
        return [
            'data_snapshot' => 'array',
            'template_snapshot' => 'array',
            'custom_fields' => 'array',
            'template_version' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CertificateRequest, $this>
     */
    public function certificateRequest(): BelongsTo
    {
        return $this->belongsTo(CertificateRequest::class);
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
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return HasMany<CertificatePrintLog, $this>
     */
    public function printLogs(): HasMany
    {
        return $this->hasMany(CertificatePrintLog::class);
    }
}
