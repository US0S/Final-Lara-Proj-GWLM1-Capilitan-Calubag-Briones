<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<string>|null $editable_fields
 */
#[Fillable([
    'certificate_type_id',
    'template_name',
    'template_code',
    'version',
    'barangay_name',
    'municipality',
    'province',
    'logo_path',
    'seal_path',
    'paper_size',
    'orientation',
    'title',
    'body_template',
    'editable_fields',
    'signatory_name',
    'signatory_position',
    'second_signatory_name',
    'second_signatory_position',
    'is_active',
])]
class CertificateTemplateSetting extends Model
{
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'editable_fields' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CertificateType, $this>
     */
    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }
}
