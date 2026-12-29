<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_template_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('certificate_type_id')
                ->constrained('certificate_types')
                ->restrictOnDelete();

            $table->unsignedInteger('version');

            $table->json('template_snapshot');

            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('change_summary')
                ->nullable();

            $table->timestamp('published_at')
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['certificate_type_id', 'version'],
                'certificate_template_type_version_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_template_versions');
    }
};
