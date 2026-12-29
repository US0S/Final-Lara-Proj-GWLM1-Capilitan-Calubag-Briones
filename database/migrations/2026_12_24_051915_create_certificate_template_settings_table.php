
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_template_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('certificate_type_id')
                ->unique()
                ->constrained('certificate_types')
                ->restrictOnDelete();

            $table->string('template_name', 150);
            $table->string('template_code', 30)->unique();

            $table->unsignedInteger('version')->default(1);

            $table->string('barangay_name', 150)
                ->default('Barangay Bahaghari');

            $table->string('municipality', 150)->nullable();
            $table->string('province', 150)->nullable();

            $table->string('logo_path')->nullable();
            $table->string('seal_path')->nullable();

            $table->string('paper_size', 20)->default('A4');
            $table->string('orientation', 20)->default('portrait');

            $table->text('title');
            $table->longText('body_template');

            // Defines which certificate-specific fields are editable.
            $table->json('editable_fields')->nullable();

            $table->string('signatory_name', 150)->nullable();
            $table->string('signatory_position', 150)->nullable();

            $table->string('second_signatory_name', 150)->nullable();
            $table->string('second_signatory_position', 150)->nullable();

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_template_settings');
    }
};
