
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_requests', function (Blueprint $table) {
            $table->decimal('required_fee', 10, 2)
                ->nullable()
                ->after('certificate_type_id');
        });

        DB::transaction(function () {
            DB::table('certificate_requests')
                ->select('id', 'certificate_type_id')
                ->chunkById(200, function ($requests) {
                    foreach ($requests as $request) {
                        $paidAmount = DB::table('payments')
                            ->where('certificate_request_id', $request->id)
                            ->where('status', 'paid')
                            ->where('amount', '>', 0)
                            ->max('amount');

                        $currentFee = DB::table('certificate_types')
                            ->where('id', $request->certificate_type_id)
                            ->value('fee');

                        if ($currentFee === null) {
                            throw new \RuntimeException(
                                'Certificate type missing for request ID: '
                                . $request->id
                            );
                        }

                        $requiredFee = $paidAmount ?? $currentFee;

                        DB::table('certificate_requests')
                            ->where('id', $request->id)
                            ->update([
                                'required_fee' => $requiredFee,
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        Schema::table('certificate_requests', function (Blueprint $table) {
            $table->dropColumn('required_fee');
        });
    }
};
