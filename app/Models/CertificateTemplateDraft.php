<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed> $template_data
 */
class CertificateTemplateDraft extends Model
{
    protected $fillable = [
        'certificate_type_id',
        'base_version',
        'revision_token',
        'template_data',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'base_version' => 'integer',
            'revision_token' => 'string',
            'template_data' => 'array',
        ];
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
