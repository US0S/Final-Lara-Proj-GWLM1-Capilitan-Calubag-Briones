<?php

namespace App\Http\Controllers;

use App\Actions\Teams\CreateTeam;
use App\Http\Requests\SaveStaffRequest;
use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(['admin', 'staff'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $accounts = User::query()
            ->when(
                filled($filters['search'] ?? null),
                fn (Builder $query) => $query->where(function (Builder $searchQuery) use ($filters): void {
                    $search = '%'.trim((string) $filters['search']).'%';
                    $searchQuery
                        ->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search);
                }),
            )
            ->when(
                filled($filters['role'] ?? null),
                fn (Builder $query) => $query->where('role', $filters['role']),
            )
            ->when(
                isset($filters['status']) && $filters['status'] !== '',
                fn (Builder $query) => $query->where(
                    'is_active',
                    $filters['status'] === 'active',
                ),
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.staff', [
            'accounts' => $accounts,
            'filters' => $filters,
            'currentUserId' => $request->user()->getKey(),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.create', ['staff' => new User]);
    }

    public function store(SaveStaffRequest $request, CreateTeam $createTeam): RedirectResponse
    {
        $attributes = $request->validated();

        $staff = DB::transaction(function () use ($attributes, $createTeam, $request): User {
            $staff = User::query()->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => $attributes['password'],
            ]);
            $staff->forceFill([
                'role' => $attributes['role'],
                'is_active' => true,
            ])->save();

            $createTeam->handle($staff, $staff->name."'s Team", isPersonal: true);
            $this->logAction($request, 'created', $staff);

            return $staff;
        });

        DashboardController::clearCache();

        return to_route('admin.staff.index')
            ->with('success', "{$staff->name} was added as an active account.");
    }

    public function edit(User $staff): View
    {
        return view('admin.staff.edit', compact('staff'));
    }

    public function update(SaveStaffRequest $request, User $staff): RedirectResponse
    {
        $attributes = $request->validated();
        $isActive = (bool) $attributes['is_active'];
        $isAdmin = $attributes['role'] === 'admin';

        if ($staff->is(auth()->user()) && (! $isAdmin || ! $isActive)) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'You cannot remove or deactivate your own administrator access.');
        }

        if (
            $staff->isAdmin()
            && $staff->is_active
            && (! $isAdmin || ! $isActive)
            && User::query()->where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'At least one active administrator account must remain.');
        }

        DB::transaction(function () use ($attributes, $isActive, $staff, $request): void {
            $staff->fill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
            ]);
            $staff->forceFill([
                'role' => $attributes['role'],
                'is_active' => $isActive,
            ]);

            if (filled($attributes['password'] ?? null)) {
                $staff->password = $attributes['password'];
            }

            $staff->save();
            $this->logAction($request, 'updated', $staff);
        });

        DashboardController::clearCache();

        return to_route('admin.staff.index')
            ->with('success', "{$staff->name}'s account was updated.");
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        if ($staff->is($request->user())) {
            return to_route('admin.staff.index')
                ->with('error', 'You cannot delete your own account.');
        }

        if (
            $staff->isAdmin()
            && $staff->is_active
            && User::query()->where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            return to_route('admin.staff.index')
                ->with('error', 'The last active administrator account cannot be deleted.');
        }

        DB::transaction(function () use ($request, $staff): void {
            $name = $staff->name;
            $staffId = $staff->getKey();

            $staff->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'staff.deleted',
                'subject_type' => User::class,
                'subject_id' => $staffId,
                'description' => "Deleted account for {$name}.",
            ]);
        });

        DashboardController::clearCache();

        return to_route('admin.staff.index')->with('success', "{$staff->name}'s account was deleted.");
    }

    private function logAction(Request $request, string $action, User $staff): void
    {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "staff.{$action}",
            'subject_type' => User::class,
            'subject_id' => $staff->getKey(),
            'description' => ucfirst($action)." account for {$staff->name} ({$staff->email}).",
        ]);
    }
}
