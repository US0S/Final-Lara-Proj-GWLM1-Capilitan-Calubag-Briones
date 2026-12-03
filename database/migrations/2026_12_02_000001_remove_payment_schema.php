<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payments');

        if (Schema::hasColumn('certificate_requests', 'or_number')) {
            Schema::table('certificate_requests', function (Blueprint $table) {
                $table->dropUnique(['or_number']);
                $table->dropColumn('or_number');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('certificate_requests', 'or_number')) {
            Schema::table('certificate_requests', function (Blueprint $table) {
                $table->string('or_number', 40)->nullable()->unique();
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('certificate_request_id')->constrained()->restrictOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('or_number', 40)->nullable()->unique();
                $table->decimal('amount', 10, 2);
                $table->string('status', 20)->default('pending')->index();
                $table->string('payment_method', 30)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }
    }
};
