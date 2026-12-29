<?php

use App\Models\StaffLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_requests', function (Blueprint $table): void {
            $table->index('requested_at');
        });

        Schema::table('staff_logs', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('module', 80)->nullable()->index();
            $table->string('status', 20)->default('success')->index();
        });

        StaffLog::query()
            ->whereNull('user_id')
            ->whereNotNull('actor_id')
            ->chunkById(100, function ($logs): void {
                foreach ($logs as $log) {
                    $log->forceFill([
                        'user_id' => $log->actor_id,
                        'module' => $log->module ?? Str::before($log->action, '.'),
                    ])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        Schema::table('staff_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['module']);
            $table->dropColumn(['module', 'status']);
        });

        Schema::table('certificate_requests', function (Blueprint $table): void {
            $table->dropIndex(['requested_at']);
        });
    }
};
