<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Barangay Administrator', 'email' => 'admin@barangay.local', 'role' => 'admin'],
            ['name' => 'Barangay Staff', 'email' => 'staff@barangay.local', 'role' => 'staff'],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('BarangayDemo2026!'),
                    'email_verified_at' => now(),
                ],
            );

            $user->forceFill(['role' => $account['role']])->save();
        }

        // Uncomment after the UI is ready to populate it with sample records:
        // $this->call(SampleBarangayDataSeeder::class);
    }
}
