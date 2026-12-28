<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveHouseholdRequest;
use App\Models\Household;
use App\Models\Purok;
use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HouseholdController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'purok_id' => ['nullable', 'integer', 'exists:puroks,id'],
        ]);

        $households = Household::query()
            ->with(['purok', 'headResident'])
            ->withCount('residents')
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('household_code', 'like', "%{$search}%")
                        ->orWhere('house_number', 'like', "%{$search}%")
                        ->orWhere('street', 'like', "%{$search}%")
                        ->orWhereHas('headResident', function (Builder $residentQuery) use ($search) {
                            $residentQuery
                                ->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $filters['purok_id'] ?? null,
                fn (Builder $query, int $purokId) => $query->where('purok_id', $purokId)
            )
            ->orderBy('household_code')
            ->paginate(15)
            ->withQueryString();

        $puroks = Purok::query()->orderBy('name')->get(['id', 'name']);

        return view('households.index', compact('households', 'puroks', 'filters'));
    }

    public function create(): View
    {
        return view('households.create', [
            'household' => new Household,
            'puroks' => Purok::query()->orderBy('name')->get(),
        ]);
    }

    public function store(SaveHouseholdRequest $request): RedirectResponse
    {
        $household = DB::transaction(function () use ($request): Household {
            $household = Household::query()->create(
                $request->validated()
            );

            $this->logAction($request, 'created', $household);

            return $household;
        });

        return to_route('households.show', $household)
            ->with('success', 'Household record created.');
    }

    public function show(Household $household): View
    {
        $household->load([
            'purok',
            'headResident',
            'residents',
        ]);

        return view('households.show', compact('household'));
    }

    public function edit(Household $household): View
    {
        $household->load(['purok', 'headResident', 'residents']);

        return view('households.edit', [
            'household' => $household,
            'puroks' => Purok::query()->orderBy('name')->get(),
        ]);
    }

    public function update(
        SaveHouseholdRequest $request,
        Household $household
    ): RedirectResponse {
        DB::transaction(function () use ($request, $household): void {
            $household->update($request->validated());

            $this->logAction($request, 'updated', $household);
        });

        return to_route('households.show', $household)
            ->with('success', 'Household record updated.');
    }

    public function destroy(Request $request, Household $household): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($household->residents()->exists()) {
            return to_route('households.index')
                ->with('error', 'This household has registered residents and cannot be deleted.');
        }

        $householdId = $household->getKey();
        $householdCode = $household->household_code;

        DB::transaction(function () use (
            $household,
            $request,
            $householdId,
            $householdCode
        ): void {
            $household->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'household.deleted',
                'subject_type' => Household::class,
                'subject_id' => $householdId,
                'description' => "Deleted household {$householdCode}.",
            ]);
        });

        return to_route('households.index')
            ->with('success', 'Household record deleted.');
    }

    private function logAction(
        Request $request,
        string $action,
        Household $household
    ): void {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "household.{$action}",
            'subject_type' => Household::class,
            'subject_id' => $household->getKey(),
            'description' => ucfirst($action)." household {$household->household_code}.",
        ]);
    }
}
