<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('certificate_template_settings')
                ->orderBy('id')
                ->chunkById(100, function ($templates) {
                    foreach ($templates as $template) {
                        $exists = DB::table(
                            'certificate_template_versions'
                        )
                            ->where(
                                'certificate_type_id',
                                $template->certificate_type_id
                            )
                            ->where('version', $template->version)
                            ->exists();

                        if ($exists) {
                            continue;
                        }

                        $snapshot = [
                            'template_name' => $template->template_name,
                            'template_code' => $template->template_code,
                            'version' => (int) $template->version,
                            'barangay_name' => $template->barangay_name,
                            'municipality' => $template->municipality,
                            'province' => $template->province,
                            'logo_path' => $template->logo_path,
                            'seal_path' => $template->seal_path,
                            'paper_size' => $template->paper_size,
                            'orientation' => $template->orientation,
                            'title' => $template->title,
                            'body_template' => $template->body_template,

                            'editable_fields' => $template->editable_fields
                                === null
                                ? []
                                : json_decode(
                                    $template->editable_fields,
                                    true,
                                    512,
                                    JSON_THROW_ON_ERROR
                                ),

                            'signatory_name' => $template->signatory_name,
                            'signatory_position' => $template->signatory_position,
                            'second_signatory_name' => $template->second_signatory_name,
                            'second_signatory_position' => $template->second_signatory_position,
                            'is_active' => (bool) $template->is_active,
                        ];

                        DB::table('certificate_template_versions')
                            ->insert([
                                'certificate_type_id' =>
                                    $template->certificate_type_id,

                                'version' => $template->version,

                                'template_snapshot' => json_encode(
                                    $snapshot,
                                    JSON_THROW_ON_ERROR |
                                    JSON_UNESCAPED_UNICODE |
                                    JSON_UNESCAPED_SLASHES
                                ),

                                'published_by' => null,

                                'change_summary' =>
                                    'Existing template preserved during version history initialization.',

                                'published_at' => null,

                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Certificate template history cannot be automatically removed.'
        );
    }
};
