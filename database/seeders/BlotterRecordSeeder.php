<?php

namespace Database\Seeders;

use App\Models\BlotterRecord;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BlotterRecordSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'Demonstration records cannot be seeded in production.'
            );
        }

        $residents = Resident::query()
            ->orderBy('id')
            ->get();

        $recorder = User::query()
            ->where('is_active', true)
            ->whereIn('role', ['admin', 'staff'])
            ->first();

        if ($residents->count() < 2 || ! $recorder) {
            throw new \RuntimeException(
                'At least two residents and one active employee are required.'
            );
        }

        $statuses = [
            'open',
            'ongoing',
            'settled',
            'referred',
        ];

        $incidents = [
            'Noise disturbance',
            'Property boundary dispute',
            'Neighborhood misunderstanding',
            'Improper waste disposal',
            'Shared pathway obstruction',
            'Parking disagreement',
            'Unattended domestic animals',
            'Community facility disagreement',
            'Drainage concern',
            'Shared fence disagreement',
        ];

        $actions = [
            'open' => null,

            'ongoing' =>
                'Both parties were contacted and scheduled for mediation.',

            'settled' =>
                'Both parties reached a peaceful agreement through barangay mediation.',

            'referred' =>
                'The matter was referred to the appropriate authority for further assessment.',
        ];

        $created = 0;

        DB::transaction(function () use (
            $residents,
            $recorder,
            $statuses,
            $incidents,
            $actions,
            &$created
        ) {
            for ($i = 0; $i < 20; $i++) {

                $complainant = $residents[
                    ($i * 3) % $residents->count()
                ];

                $respondent = $residents[
                    ($i * 3 + 1) % $residents->count()
                ];

                $status = $statuses[$i % count($statuses)];

                $incident = $incidents[
                    $i % count($incidents)
                ];

                $record = BlotterRecord::firstOrCreate(
                    [
                        'blotter_number' => sprintf(
                            'BB-BLT-DEMO-%04d',
                            $i + 1
                        ),
                    ],
                    [
                        'complainant_id' => $complainant->id,

                        'respondent_id' => $respondent->id,

                        'recorded_by' => $recorder->id,

                        'incident_date' => now()
                            ->subDays($i + 1)
                            ->toDateString(),

                        'incident_time' => sprintf(
                            '%02d:30:00',
                            8 + ($i % 9)
                        ),

                        'location' => sprintf(
                            'Purok %d, Barangay Bahaghari',
                            ($i % 10) + 1
                        ),

                        'incident_description' =>
                            '[DEMO ONLY] Fictional training scenario: '
                            . $incident
                            . '. Barangay assistance was requested.',

                        'action_taken' => $actions[$status],

                        'status' => $status,
                    ]
                );

                if ($record->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        $this->command?->info(
            "Blotter demonstration seeding completed. "
            . "{$created} new records created."
        );
    }
}
