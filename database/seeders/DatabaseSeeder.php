<?php

namespace Database\Seeders;

use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Household;
use App\Models\Payment;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $users = $this->seedUsers();
            $puroks = $this->seedPuroks();
            $households = $this->seedHouseholds($puroks);
            $residents = $this->seedResidents($households);
            $types = $this->seedCertificateTypes();

            $this->seedRequestsAndPayments($residents, $types, $users);
        });
    }

    /**
     * @return array{admin: User, staff: User, processor: User}
     */
    private function seedUsers(): array
    {
        $accounts = [
            ['name' => 'Barangay Administrator', 'email' => 'admin@barangay.local', 'role' => 'admin'],
            ['name' => 'Barangay Staff', 'email' => 'staff@barangay.local', 'role' => 'staff'],
            ['name' => 'Alicia Reyes', 'email' => 'staff01@barangay.local', 'role' => 'staff'],
            ['name' => 'Benito Santos', 'email' => 'staff02@barangay.local', 'role' => 'staff'],
            ['name' => 'Carina Dela Cruz', 'email' => 'staff03@barangay.local', 'role' => 'staff'],
            ['name' => 'Danilo Mendoza', 'email' => 'staff04@barangay.local', 'role' => 'staff'],
            ['name' => 'Elena Bautista', 'email' => 'staff05@barangay.local', 'role' => 'staff'],
            ['name' => 'Felipe Garcia', 'email' => 'staff06@barangay.local', 'role' => 'staff'],
            ['name' => 'Gloria Ramos', 'email' => 'staff07@barangay.local', 'role' => 'staff'],
            ['name' => 'Hector Villanueva', 'email' => 'staff08@barangay.local', 'role' => 'staff'],
        ];

        $users = [];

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
            $users[] = $user;
        }

        return [
            'admin' => $users[0],
            'staff' => $users[1],
            'processor' => $users[2],
        ];
    }

    /**
     * @return array<int, Purok>
     */
    private function seedPuroks(): array
    {
        $puroks = [];

        for ($number = 1; $number <= 10; $number++) {
            $puroks[] = Purok::query()->updateOrCreate(
                ['code' => sprintf('P-%02d', $number)],
                [
                    'name' => "Purok {$number}",
                    'sitio' => $number <= 5 ? 'Riverside' : 'Upland',
                ],
            );
        }

        return $puroks;
    }

    /**
     * @param  array<int, Purok>  $puroks
     * @return array<int, Household>
     */
    private function seedHouseholds(array $puroks): array
    {
        $streets = [
            'Rizal Street', 'Mabini Street', 'Bonifacio Street', 'Luna Street', 'Del Pilar Street',
            'Burgos Street', 'Jacinto Street', 'Aguinaldo Street', 'Quezon Street', 'Laurel Street',
        ];
        $households = [];

        foreach ($puroks as $index => $purok) {
            $households[] = Household::query()->updateOrCreate(
                ['household_code' => sprintf('HH-%03d', $index + 1)],
                [
                    'purok_id' => $purok->id,
                    'house_number' => (string) (10 + ($index * 2)),
                    'street' => $streets[$index],
                ],
            );
        }

        return $households;
    }

    /**
     * @param  array<int, Household>  $households
     * @return array<int, Resident>
     */
    private function seedResidents(array $households): array
    {
        $profiles = [
            ['Mila', 'Santos', 'female', '1964-04-12', 'married', true, 'Vendor', 'Senior Citizen'],
            ['Ramon', 'Santos', 'male', '1960-11-03', 'married', true, 'Driver', null],
            ['Lorna', 'Reyes', 'female', '1987-02-15', 'married', true, 'Teacher', null],
            ['Mario', 'Reyes', 'male', '1985-09-20', 'married', true, 'Carpenter', null],
            ['Nena', 'Dela Cruz', 'female', '1958-07-07', 'widowed', true, 'Retired', 'Senior Citizen'],
            ['Paolo', 'Dela Cruz', 'male', '2001-01-19', 'single', false, 'Student', null],
            ['Rita', 'Mendoza', 'female', '1993-06-22', 'single', true, 'Clerk', null],
            ['Samuel', 'Mendoza', 'male', '1990-12-01', 'married', true, 'Mechanic', null],
            ['Teresita', 'Bautista', 'female', '1971-03-30', 'married', true, 'Cook', null],
            ['Victor', 'Bautista', 'male', '1968-05-14', 'married', true, 'Farmer', null],
            ['Wendy', 'Garcia', 'female', '1998-08-09', 'single', true, 'Sales Associate', null],
            ['Xavier', 'Garcia', 'male', '2004-10-28', 'single', false, 'Student', null],
            ['Yolanda', 'Ramos', 'female', '1955-02-25', 'widowed', true, 'Retired', 'Senior Citizen'],
            ['Zandro', 'Ramos', 'male', '1982-04-17', 'married', true, 'Electrician', null],
            ['Amelia', 'Villanueva', 'female', '1979-01-08', 'married', true, 'Caregiver', null],
            ['Berto', 'Villanueva', 'male', '1977-07-26', 'married', true, 'Fisher', null],
            ['Celia', 'Flores', 'female', '2000-09-11', 'single', true, 'Cashier', 'PWD'],
            ['Dante', 'Flores', 'male', '1997-12-16', 'single', true, 'Laborer', null],
            ['Estela', 'Navarro', 'female', '1989-05-05', 'married', true, 'Seamstress', null],
            ['Fabian', 'Navarro', 'male', '1988-03-21', 'married', true, 'Welder', null],
        ];
        $residents = [];

        foreach ($profiles as $index => $profile) {
            $household = $households[intdiv($index, 2)];
            $resident = Resident::query()->updateOrCreate(
                [
                    'household_id' => $household->id,
                    'first_name' => $profile[0],
                    'last_name' => $profile[1],
                ],
                [
                    'sex' => $profile[2],
                    'birth_date' => $profile[3],
                    'civil_status' => $profile[4],
                    'is_registered_voter' => $profile[5],
                    'occupation' => $profile[6],
                    'sector' => $profile[7],
                    'residency_status' => 'active',
                ],
            );

            $residents[] = $resident;
        }

        foreach ($households as $index => $household) {
            $household->update(['head_resident_id' => $residents[$index * 2]->id]);
        }

        return $residents;
    }

    /**
     * @return array<int, CertificateType>
     */
    private function seedCertificateTypes(): array
    {
        $items = [
            ['BC', 'Barangay Clearance', 50],
            ['CR', 'Certificate of Residency', 50],
            ['CI', 'Certificate of Indigency', 0],
            ['GM', 'Certificate of Good Moral Character', 50],
            ['FTJ', 'First Time Job Seeker Certificate', 0],
            ['BP', 'Barangay Business Clearance', 150],
            ['SP', 'Solo Parent Certification', 0],
            ['SC', 'Senior Citizen Certification', 0],
            ['TR', 'Barangay Travel Certification', 50],
            ['CO', 'Certificate of Ownership', 100],
        ];
        $types = [];

        foreach ($items as [$code, $name, $fee]) {
            $types[] = CertificateType::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'fee' => $fee, 'is_active' => true],
            );
        }

        return $types;
    }

    /**
     * @param  array<int, Resident>  $residents
     * @param  array<int, CertificateType>  $types
     * @param  array{admin: User, staff: User, processor: User}  $users
     */
    private function seedRequestsAndPayments(array $residents, array $types, array $users): void
    {
        $statuses = ['released', 'released', 'released', 'pending', 'approved', 'rejected', 'released', 'pending', 'approved', 'released'];
        $paidRequests = [0, 1, 2, 6, 8, 9];

        foreach ($statuses as $index => $status) {
            $requestedAt = now()->subDays(20 - $index);
            $paid = in_array($index, $paidRequests, true);
            $processed = $status !== 'pending';
            $orNumber = $paid ? sprintf('OR-2026-%04d', $index + 1) : null;

            $request = CertificateRequest::query()->updateOrCreate(
                ['control_number' => sprintf('CERT-2026-%04d', $index + 1)],
                [
                    'resident_id' => $residents[$index]->id,
                    'certificate_type_id' => $types[$index]->id,
                    'processed_by' => $processed ? $users['processor']->id : null,
                    'purpose' => ['Employment', 'School enrollment', 'Medical assistance'][$index % 3],
                    'status' => $status,
                    'or_number' => $orNumber,
                    'requested_at' => $requestedAt,
                    'processed_at' => $processed ? $requestedAt->copy()->addDay() : null,
                    'released_at' => $status === 'released' ? $requestedAt->copy()->addDays(2) : null,
                    'remarks' => $status === 'rejected' ? 'Incomplete supporting documents.' : null,
                ],
            );

            Payment::query()->updateOrCreate(
                ['certificate_request_id' => $request->id],
                [
                    'received_by' => $paid ? $users['staff']->id : null,
                    'or_number' => $orNumber,
                    'amount' => $types[$index]->fee,
                    'status' => $paid ? 'paid' : ($status === 'rejected' ? 'refunded' : 'pending'),
                    'payment_method' => $paid ? 'cash' : null,
                    'paid_at' => $paid ? $requestedAt->copy()->addDay() : null,
                ],
            );
        }
    }
}
