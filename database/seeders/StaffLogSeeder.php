<?php

namespace Database\Seeders;

use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffLogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@barangay.local')->firstOrFail();
        $staff = User::query()->where('email', 'staff@barangay.local')->firstOrFail();
        $activities = [
            [$admin, 'login', 'authentication', 'Administrator signed in.', now()->subDays(9), 'success'],
            [$staff, 'created', 'residents', 'Registered resident BB-2026-0201.', now()->subDays(8), 'success'],
            [$staff, 'updated', 'households', 'Updated household HH-0042 details.', now()->subDays(7), 'success'],
            [$admin, 'updated', 'staff', 'Updated a staff account role.', now()->subDays(6), 'success'],
            [$staff, 'approved', 'certificate_requests', 'Approved certificate request CERT-2026-0031.', now()->subDays(5), 'success'],
            [$staff, 'printed', 'reports', 'Printed the certificate request report.', now()->subDays(4), 'success'],
            [$admin, 'updated', 'account_settings', 'Updated account profile details.', now()->subDays(3), 'success'],
            [$staff, 'created', 'blotter_records', 'Recorded a new blotter entry.', now()->subDays(2), 'success'],
            [$admin, 'failed_login', 'authentication', 'A sign-in attempt was rejected.', now()->subDay(), 'failed'],
            [$staff, 'logout', 'authentication', 'Staff member signed out.', now(), 'success'],
        ];

        foreach ($activities as [$user, $action, $module, $description, $createdAt, $status]) {
            $log = StaffLog::query()->firstOrCreate(
                ['action' => $action, 'description' => $description],
                [
                    'user_id' => $user->getKey(),
                    'actor_id' => $user->getKey(),
                    'module' => $module,
                    'status' => $status,
                    'subject_type' => $module,
                ],
            );
            $log->forceFill(['created_at' => $createdAt])->saveQuietly();
        }
    }
}
