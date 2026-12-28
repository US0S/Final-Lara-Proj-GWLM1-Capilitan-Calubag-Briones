<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function certificateRequest(): BelongsTo
    {
        return $this->belongsTo(CertificateRequest::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function printLogs(): HasMany
    {
        return $this->hasMany(CertificatePrintLog::class);
    }
}
