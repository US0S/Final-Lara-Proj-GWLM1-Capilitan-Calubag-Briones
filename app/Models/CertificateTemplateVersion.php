<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property array<string, mixed> $template_snapshot
 */
class CertificateTemplateVersion extends Model
{
    protected $fillable = [
        'certificate_type_id',
        'version',
        'template_snapshot',
        'published_by',
        'change_summary',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'template_snapshot' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Published certificate template versions cannot be modified.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Published certificate template versions cannot be deleted.'
            );
        });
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
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
