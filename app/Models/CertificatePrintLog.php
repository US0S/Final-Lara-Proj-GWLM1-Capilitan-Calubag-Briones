<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'issued_certificate_id',
    'printed_by',
    'action',
    'copies',
    'file_path',
    'remarks',
    'printed_at',
])]
class CertificatePrintLog extends Model
{
    protected function casts(): array
    {
        return [
            'copies' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<IssuedCertificate, $this>
     */
    public function issuedCertificate(): BelongsTo
    {
        return $this->belongsTo(IssuedCertificate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }
}
