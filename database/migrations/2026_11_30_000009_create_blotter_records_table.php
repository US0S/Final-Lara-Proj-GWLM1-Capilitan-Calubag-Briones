<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blotter_records', function (Blueprint $table) {
            $table->id();
            $table->string('blotter_number', 40)->unique();
            $table->foreignId('complainant_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('respondent_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('incident_date')->index();
            $table->time('incident_time')->nullable();
            $table->string('location');
            $table->text('incident_description');
            $table->text('action_taken')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blotter_records');
    }
};
