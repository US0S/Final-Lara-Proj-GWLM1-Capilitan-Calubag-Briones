<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveResidentRequest;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ResidentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'sex' => ['nullable', Rule::in(['female', 'male', 'other'])],
            'civil_status' => ['nullable', Rule::in(['single', 'married', 'widowed', 'divorced', 'separated'])],
            'citizenship' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:80'],
            'educational_attainment' => ['nullable', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'residency_status' => ['nullable', Rule::in(['active', 'transferred', 'deceased'])],
            'profile_status' => ['nullable', Rule::in(['active', 'incomplete', 'under_review'])],
            'is_registered_voter' => ['nullable', Rule::in(['0', '1'])],
            'purok_id' => ['nullable', 'integer', 'exists:puroks,id'],
            'age_min' => ['nullable', 'integer', 'between:0,120'],
            'age_max' => ['nullable', 'integer', 'between:0,120'],
        ]);

        $residents = Resident::query()
            ->with(['household.purok'])
            ->filter($filters)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        $puroks = Cache::remember(
            'resident-registry.puroks.v2',
            now()->addMinutes(30),
            fn (): array => Purok::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Purok $purok): array => [
                    'id' => $purok->id,
                    'name' => $purok->name,
                ])
                ->all(),
        );

        return view('residents.index', compact('filters', 'puroks', 'residents'));
    }

    public function create(): View
    {
        return view('residents.create', [
            'resident' => new Resident,
            'households' => $this->households(),
        ]);
    }

    public function store(SaveResidentRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $photo = $attributes['photo'] ?? null;
        unset($attributes['photo']);

        $resident = DB::transaction(function () use ($attributes, $photo, $request): Resident {
            $resident = Resident::query()->create($attributes);
            $resident->forceFill([
                'resident_code' => sprintf('BB-%d-%04d', now()->year, $resident->getKey()),
            ])->save();

            if ($photo !== null) {
                $photoPath = $photo->storePublicly('residents', 'public');
                if (! is_string($photoPath)) {
                    throw new RuntimeException('Resident photo could not be saved.');
                }

                $resident->forceFill(['photo_path' => $photoPath])->save();
            }

            $this->logAction($request, 'created', $resident);

            return $resident;
        });

        DashboardController::clearCache();

        return to_route('residents.show', $resident)
            ->with('success', 'Resident record created.');
    }

    public function show(Resident $resident): View
    {
        $resident->load(['household.purok']);

        return view('residents.show', compact('resident'));
    }

    public function edit(Resident $resident): View
    {
        $resident->load(['household.purok']);

        return view('residents.edit', [
            'resident' => $resident,
            'households' => $this->households(),
        ]);
    }

    public function update(SaveResidentRequest $request, Resident $resident): RedirectResponse
    {
        $attributes = $request->validated();
        $photo = $attributes['photo'] ?? null;
        $previousPhotoPath = $resident->photo_path;
        unset($attributes['photo']);

        DB::transaction(function () use ($attributes, $photo, $resident, $request): void {
            $resident->update($attributes);

            if ($photo !== null) {
                $photoPath = $photo->storePublicly('residents', 'public');
                if (! is_string($photoPath)) {
                    throw new RuntimeException('Resident photo could not be saved.');
                }

                $resident->forceFill(['photo_path' => $photoPath])->save();
            }

            $this->logAction($request, 'updated', $resident);
        });
        if ($photo !== null && $previousPhotoPath !== null) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        DashboardController::clearCache();

        return to_route('residents.show', $resident)
            ->with('success', 'Resident record updated.');
    }

    public function destroy(Request $request, Resident $resident): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($resident->certificateRequests()->exists()) {
            return to_route('residents.show', $resident)
                ->with('error', 'This resident has certificate history and cannot be deleted.');
        }

        $photoPath = $resident->photo_path;
        $residentId = $resident->getKey();
        $residentCode = $resident->resident_code;

        DB::transaction(function () use ($resident, $request, $residentId, $residentCode): void {
            $resident->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'resident.deleted',
                'subject_type' => Resident::class,
                'subject_id' => $residentId,
                'description' => "Deleted resident {$residentCode}.",
            ]);
        });
        if ($photoPath !== null) {
            Storage::disk('public')->delete($photoPath);
        }

        DashboardController::clearCache();

        return to_route('residents.index')->with('success', 'Resident record deleted.');
    }

    /**
     * @return Collection<int, Household>
     */
    private function households(): Collection
    {
        return Household::query()
            ->with('purok')
            ->orderBy('household_code')
            ->get();
    }

    private function logAction(Request $request, string $action, Resident $resident): void
    {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "resident.{$action}",
            'subject_type' => Resident::class,
            'subject_id' => $resident->getKey(),
            'description' => ucfirst($action)." resident {$resident->resident_code}.",
        ]);
    }
}
