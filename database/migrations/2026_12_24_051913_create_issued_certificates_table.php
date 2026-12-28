
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issued_certificates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('certificate_request_id')
                ->unique()
                ->constrained('certificate_requests')
                ->restrictOnDelete();

            $table->foreignId('resident_id')
                ->constrained('residents')
                ->restrictOnDelete();

            $table->foreignId('certificate_type_id')
                ->constrained('certificate_types')
                ->restrictOnDelete();

            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('certificate_number', 60)->unique();

            $table->string('template_code', 30);
            $table->unsignedInteger('template_version')->default(1);

            // Permanent copy of resident and request information.
            $table->json('data_snapshot');

            // Permanent copy of the wording and template settings.
            $table->json('template_snapshot');

            // Editable certificate-specific information.
            $table->json('custom_fields')->nullable();

            // Generated PDF location.
            $table->string('pdf_path')->nullable();

            $table->timestamp('issued_at');
            $table->timestamps();

            $table->index('template_code');
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_certificates');
    }
};
