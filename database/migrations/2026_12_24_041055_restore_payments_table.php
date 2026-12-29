<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();

                $table->foreignId('certificate_request_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->foreignId('received_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->string('or_number', 40)
                    ->nullable()
                    ->unique();

                $table->decimal('amount', 10, 2);

                $table->string('status', 20)
                    ->default('pending')
                    ->index();

                $table->string('payment_method', 30)
                    ->nullable();

                $table->timestamp('paid_at')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
