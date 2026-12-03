<?php

namespace Database\Seeders;

use App\Models\CertificateRequest;
use App\Models\CertificateType;
use App\Models\Household;
<<<<<<< HEAD
=======
use App\Models\Payment;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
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

<<<<<<< HEAD
            $this->seedCertificateRequests($residents, $types, $users);
=======
            $this->seedRequestsAndPayments($residents, $types, $users);
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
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

        for ($number = 1; $number <= 200; $number++) {
            $purok = $puroks[intdiv($number - 1, 20)];

            $households[] = Household::query()->updateOrCreate(
                ['household_code' => sprintf('HH-%04d', $number)],
                [
                    'purok_id' => $purok->id,
                    'house_number' => (string) (10 + (($number - 1) % 40)),
                    'street' => $streets[($number - 1) % count($streets)],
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
        $firstNames = [
            'Mila', 'Ramon', 'Lorna', 'Mario', 'Nena', 'Paolo', 'Rita', 'Samuel', 'Teresita', 'Victor',
            'Wendy', 'Xavier', 'Yolanda', 'Zandro', 'Amelia', 'Berto', 'Celia', 'Dante', 'Estela', 'Fabian',
            'Grace', 'Hernando', 'Imelda', 'Jaime', 'Katrina', 'Leonardo', 'Maribel', 'Nestor', 'Olivia', 'Pedro',
            'Rosario', 'Salvador', 'Trinidad', 'Urbano', 'Victoria', 'Wilfredo', 'Anita', 'Bernardo', 'Corazon', 'Domingo',
        ];
        $middleNames = [
            'Aguilar', 'Bautista', 'Castillo', 'Domingo', 'Espinoza', 'Fernandez', 'Gonzales', 'Herrera', 'Ibarra', 'Jimenez',
            'Labrador', 'Manalo', 'Natividad', 'Ocampo', 'Pascual', 'Quizon', 'Rivera', 'Soriano', 'Tolentino', 'Uy',
        ];
        $lastNames = [
            'Santos', 'Reyes', 'Dela Cruz', 'Mendoza', 'Bautista', 'Garcia', 'Ramos', 'Villanueva', 'Flores', 'Navarro',
            'Aquino', 'Castro', 'Dizon', 'Enriquez', 'Francisco', 'Gomez', 'Hernandez', 'Ignacio', 'Lopez', 'Mercado',
        ];
        $occupations = [
            'Farmer', 'Vendor', 'Driver', 'Teacher', 'Carpenter', 'Clerk', 'Mechanic', 'Cook', 'Fisher', 'Electrician',
            'Caregiver', 'Cashier', 'Laborer', 'Seamstress', 'Welder', 'Student', 'Small Business Owner', 'Construction Worker',
        ];
        $residents = [];

        foreach ($households as $householdIndex => $household) {
            for ($member = 0; $member < 3; $member++) {
                $number = ($householdIndex * 3) + $member;
                $firstName = $firstNames[($number * 7) % count($firstNames)];
                $lastName = $lastNames[($householdIndex * 3 + $member) % count($lastNames)];
                $year = 1950 + ($number % 57);
                $month = 1 + (($number * 7) % 12);
                $day = 1 + (($number * 11) % 28);
                $age = now()->year - $year;
                $sector = $age >= 60
                    ? 'Senior Citizen'
                    : ($number % 23 === 0 ? 'PWD' : null);

                $resident = Resident::query()->updateOrCreate(
                    [
                        'household_id' => $household->id,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                    ],
                    [
                        'middle_name' => $middleNames[($number * 11) % count($middleNames)],
                        'suffix' => $number % 73 === 0 ? 'Jr.' : null,
                        'sex' => $number % 2 === 0 ? 'female' : 'male',
                        'birth_date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
                        'civil_status' => ['single', 'married', 'widowed', 'single'][$number % 4],
                        'is_registered_voter' => $age >= 18 && $number % 17 !== 0,
                        'occupation' => $occupations[$number % count($occupations)],
                        'sector' => $sector,
                        'residency_status' => $number % 97 === 0 ? 'transferred' : 'active',
                    ],
                );

                $residents[] = $resident;

                if ($member === 0) {
                    $household->update(['head_resident_id' => $resident->id]);
                }
            }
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
<<<<<<< HEAD
    private function seedCertificateRequests(array $residents, array $types, array $users): void
=======
    private function seedRequestsAndPayments(array $residents, array $types, array $users): void
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    {
        $purposes = [
            'Employment application',
            'School enrollment',
            'Medical assistance',
            'Local business permit',
            'Housing assistance',
            'Travel requirement',
            'Scholarship application',
            'Personal records',
        ];

        for ($number = 1; $number <= 100; $number++) {
            $index = $number - 1;
            $status = match (true) {
                $index < 40 => 'released',
                $index < 60 => 'approved',
                $index < 70 => 'rejected',
                default => 'pending',
            };
<<<<<<< HEAD
            $processed = $status !== 'pending';
            $requestedAt = now()->subDays(100 - $index);
=======
            $paid = $index < 60;
            $processed = $status !== 'pending';
            $requestedAt = now()->subDays(100 - $index);
            $orNumber = $paid ? sprintf('OR-2026-%04d', $number) : null;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
            $resident = $residents[$index * 3];
            $certificateType = $types[$index % count($types)];

            $request = CertificateRequest::query()->updateOrCreate(
                ['control_number' => sprintf('CERT-2026-%04d', $number)],
                [
                    'resident_id' => $resident->id,
                    'certificate_type_id' => $certificateType->id,
                    'processed_by' => $processed ? $users['processor']->id : null,
                    'purpose' => $purposes[$index % count($purposes)],
                    'status' => $status,
<<<<<<< HEAD
=======
                    'or_number' => $orNumber,
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
                    'requested_at' => $requestedAt,
                    'processed_at' => $processed ? $requestedAt->copy()->addDay() : null,
                    'released_at' => $status === 'released' ? $requestedAt->copy()->addDays(2) : null,
                    'remarks' => $status === 'rejected' ? 'Supporting documentation requires follow-up.' : null,
                ],
            );
<<<<<<< HEAD
=======

            if ($index < 70) {
                Payment::query()->updateOrCreate(
                    ['certificate_request_id' => $request->id],
                    [
                        'received_by' => $users['staff']->id,
                        'or_number' => $orNumber,
                        'amount' => $certificateType->fee,
                        'status' => $paid ? 'paid' : 'refunded',
                        'payment_method' => 'cash',
                        'paid_at' => $requestedAt->copy()->addDay(),
                    ],
                );
            }
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
        }
    }
}
