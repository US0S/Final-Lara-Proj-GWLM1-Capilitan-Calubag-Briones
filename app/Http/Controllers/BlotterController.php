<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBlotterRequest;
use App\Models\BlotterRecord;
use App\Models\Resident;
use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BlotterController extends Controller
{
    private const STATUSES = [
        'open' => 'Open',
        'ongoing' => 'Ongoing',
        'settled' => 'Settled',
        'referred' => 'Referred',
    ];

    private const TRANSITIONS = [
        'open' => ['open', 'ongoing', 'settled', 'referred'],
        'ongoing' => ['ongoing', 'settled', 'referred'],
        'settled' => [],
        'referred' => [],
    ];

    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => [
                'nullable',
                Rule::in(array_keys(self::STATUSES)),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
        ]);

        $records = BlotterRecord::query()
            ->with(['complainant', 'respondent', 'recorder'])
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $like = "%{$search}%";

                    $query->where(function (Builder $searchQuery) use ($like): void {
                        $searchQuery
                            ->where('blotter_number', 'like', $like)
                            ->orWhere('location', 'like', $like)
                            ->orWhereHas(
                                'complainant',
                                function (Builder $residentQuery) use ($like): void {
                                    $residentQuery
                                        ->where('first_name', 'like', $like)
                                        ->orWhere('middle_name', 'like', $like)
                                        ->orWhere('last_name', 'like', $like)
                                        ->orWhere('resident_code', 'like', $like);
                                }
                            )
                            ->orWhereHas(
                                'respondent',
                                function (Builder $residentQuery) use ($like): void {
                                    $residentQuery
                                        ->where('first_name', 'like', $like)
                                        ->orWhere('middle_name', 'like', $like)
                                        ->orWhere('last_name', 'like', $like)
                                        ->orWhere('resident_code', 'like', $like);
                                }
                            );
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('status', $status)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('incident_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('incident_date', '<=', $date)
            )
            ->latest('incident_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total' => BlotterRecord::query()->count(),
            'open' => BlotterRecord::query()
                ->where('status', 'open')->count(),
            'ongoing' => BlotterRecord::query()
                ->where('status', 'ongoing')->count(),
            'settled' => BlotterRecord::query()
                ->where('status', 'settled')->count(),
            'referred' => BlotterRecord::query()
                ->where('status', 'referred')->count(),
        ];

        $statuses = self::STATUSES;

        return view('blotter.index', compact(
            'records',
            'filters',
            'statistics',
            'statuses'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorizeAccess($request);

        return view('blotter.create', [
            'blotterRecord' => new BlotterRecord([
                'status' => 'open',
            ]),
            'residents' => $this->getResidents(),
            'statuses' => [
                'open' => 'Open',
            ],
        ]);
    }

    public function store(
        SaveBlotterRequest $request
    ): RedirectResponse {
        $this->authorizeAccess($request);

        $data = $request->validated();

        if ($data['status'] !== 'open') {
            throw ValidationException::withMessages([
                'status' => 'New blotter records must have an open status.',
            ]);
        }

        $blotterRecord = DB::transaction(
            function () use ($request, $data): BlotterRecord {
                $record = BlotterRecord::query()->create([
                    ...$data,
                    'blotter_number' => $this->generateBlotterNumber(),
                    'recorded_by' => $request->user()->getKey(),
                    'status' => 'open',
                ]);

                $this->logAction($request, 'created', $record);

                return $record;
            }
        );

        return to_route('blotter.show', $blotterRecord)
            ->with('success', 'Blotter record created successfully.');
    }

    public function show(
        Request $request,
        BlotterRecord $blotterRecord
    ): View {
        $this->authorizeAccess($request);

        $blotterRecord->load([
            'complainant',
            'respondent',
            'recorder',
        ]);

        $statuses = self::STATUSES;

        return view('blotter.show', compact(
            'blotterRecord',
            'statuses'
        ));
    }

    public function edit(
        Request $request,
        BlotterRecord $blotterRecord
    ): View|RedirectResponse {
        $this->authorizeAccess($request);

        if ($this->isFinalized($blotterRecord)) {
            return to_route('blotter.show', $blotterRecord)
                ->with('error', 'Finalized blotter records cannot be edited.');
        }

        $allowedStatuses = self::TRANSITIONS[
            $blotterRecord->status
        ] ?? [];

        $statuses = array_intersect_key(
            self::STATUSES,
            array_flip($allowedStatuses)
        );

        return view('blotter.edit', [
            'blotterRecord' => $blotterRecord,
            'residents' => $this->getResidents(),
            'statuses' => $statuses,
        ]);
    }

    public function update(
        SaveBlotterRequest $request,
        BlotterRecord $blotterRecord
    ): RedirectResponse {
        $this->authorizeAccess($request);

        $data = $request->validated();

        DB::transaction(function () use (
            $request,
            $blotterRecord,
            $data
        ): void {
            $record = BlotterRecord::query()
                ->lockForUpdate()
                ->findOrFail((int) $blotterRecord->getKey());

            if ($this->isFinalized($record)) {
                throw ValidationException::withMessages([
                    'status' => 'Finalized blotter records cannot be modified.',
                ]);
            }

            $previousStatus = $record->status;

            $allowedStatuses = self::TRANSITIONS[
                $previousStatus
            ] ?? [];

            if (! in_array(
                $data['status'],
                $allowedStatuses,
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => 'This case status transition is not allowed.',
                ]);
            }

            $record->update($data);

            $this->logAction(
                $request,
                'updated',
                $record
            );

            if ($previousStatus !== $record->status) {
                StaffLog::query()->create([
                    'actor_id' => $request->user()->getKey(),
                    'action' => 'blotter.status_changed',
                    'subject_type' => BlotterRecord::class,
                    'subject_id' => $record->getKey(),
                    'description' => "Blotter {$record->blotter_number} status changed "
                        ."from {$previousStatus} to {$record->status}.",
                ]);
            }
        });

        return to_route('blotter.show', $blotterRecord)
            ->with('success', 'Blotter record updated successfully.');
    }

    public function destroy(
        Request $request,
        BlotterRecord $blotterRecord
    ): RedirectResponse {
        $this->authorizeAccess($request);

        abort_unless($request->user()->isAdmin(), 403);

        $deleted = DB::transaction(function () use (
            $request,
            $blotterRecord
        ): bool {
            $record = BlotterRecord::query()
                ->lockForUpdate()
                ->findOrFail((int) $blotterRecord->getKey());

            if (
                $record->status !== 'open'
                || filled($record->action_taken)
            ) {
                return false;
            }

            $recordId = $record->getKey();
            $recordNumber = $record->blotter_number;

            $record->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'blotter.deleted',
                'subject_type' => BlotterRecord::class,
                'subject_id' => $recordId,
                'description' => "Deleted blotter record {$recordNumber}.",
            ]);

            return true;
        });

        if (! $deleted) {
            return to_route('blotter.show', $blotterRecord)
                ->with(
                    'error',
                    'Only open blotter records without recorded actions can be deleted.'
                );
        }

        return to_route('blotter.index')
            ->with('success', 'Blotter record deleted successfully.');
    }

    /**
     * @return Collection<int, Resident>
     */
    private function getResidents(): Collection
    {
        return Resident::query()
            ->with(['household.purok'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('resident_code')
            ->get([
                'id',
                'household_id',
                'resident_code',
                'first_name',
                'middle_name',
                'last_name',
                'suffix',
            ]);
    }

    private function generateBlotterNumber(): string
    {
        do {
            $number = 'BB-BLT-'
                .now()->format('Y')
                .'-'
                .Str::upper(Str::random(12));
        } while (
            BlotterRecord::query()
                ->where('blotter_number', $number)
                ->exists()
        );

        return $number;
    }

    private function isFinalized(
        BlotterRecord $record
    ): bool {
        return in_array(
            $record->status,
            ['settled', 'referred'],
            true
        );
    }

    private function authorizeAccess(
        Request $request
    ): void {
        $user = $request->user();

        abort_unless(
            $user !== null
            && $user->is_active
            && in_array($user->role, ['admin', 'staff'], true),
            403
        );
    }

    private function logAction(
        Request $request,
        string $action,
        BlotterRecord $record
    ): void {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "blotter.{$action}",
            'subject_type' => BlotterRecord::class,
            'subject_id' => $record->getKey(),
            'description' => ucfirst($action)
                ." blotter record {$record->blotter_number}.",
        ]);
    }
}
