
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_print_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('issued_certificate_id')
                ->constrained('issued_certificates')
                ->restrictOnDelete();

            $table->foreignId('printed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action', 20)->default('printed');

            $table->unsignedInteger('copies')->default(1);

            $table->string('file_path')->nullable();

            $table->text('remarks')->nullable();

            $table->timestamp('printed_at');

            $table->timestamps();

            $table->index(['issued_certificate_id', 'printed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_print_logs');
    }
};
