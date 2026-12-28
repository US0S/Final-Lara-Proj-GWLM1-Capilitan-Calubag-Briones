
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_template_drafts', function (Blueprint $table) {
            $table->uuid('revision_token')
                ->nullable()
                ->after('base_version');
        });

        DB::table('certificate_template_drafts')
            ->whereNull('revision_token')
            ->chunkById(100, function ($drafts) {
                foreach ($drafts as $draft) {
                    DB::table('certificate_template_drafts')
                        ->where('id', $draft->id)
                        ->update([
                            'revision_token' => (string) Str::uuid(),
                        ]);
                }
            });

        Schema::table('certificate_template_drafts', function (Blueprint $table) {
            $table->uuid('revision_token')
                ->nullable(false)
                ->change();

            $table->unique('revision_token');
        });
    }

    public function down(): void
    {
        Schema::table('certificate_template_drafts', function (Blueprint $table) {
            $table->dropUnique(['revision_token']);
            $table->dropColumn('revision_token');
        });
    }
};
