<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_template_drafts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('certificate_type_id')
                ->unique()
                ->constrained('certificate_types')
                ->restrictOnDelete();

            $table->unsignedInteger('base_version')
                ->default(0);

            $table->json('template_data');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_template_drafts');
    }
};
