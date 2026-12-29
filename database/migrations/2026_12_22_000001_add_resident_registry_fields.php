<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('resident_code', 30)->nullable()->unique();
            $table->string('photo_path')->nullable();
            $table->string('birthplace', 150)->nullable();
            $table->string('citizenship', 80)->default('Filipino');
            $table->string('religion', 80)->nullable();
            $table->string('educational_attainment', 80)->nullable();
            $table->string('profile_status', 30)->default('active')->index();
            $table->index('last_name');
            $table->index('civil_status');
            $table->index('citizenship');
            $table->index('religion');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropUnique(['resident_code']);
            $table->dropIndex(['profile_status']);
            $table->dropIndex(['last_name']);
            $table->dropIndex(['civil_status']);
            $table->dropIndex(['citizenship']);
            $table->dropIndex(['religion']);
            $table->dropColumn([
                'resident_code',
                'photo_path',
                'birthplace',
                'citizenship',
                'religion',
                'educational_attainment',
                'profile_status',
            ]);
        });
    }
};
