<?php

namespace App\Http\Controllers;

use App\Models\StaffLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffLogController extends Controller
{
    private const STATUSES = ['success', 'failed'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $logs = StaffLog::query()
            ->with(['user', 'actor'])
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $query) use ($filters): void {
                    $search = trim((string) $filters['search']);
                    $query->where(function (Builder $searchQuery) use ($search): void {
                        $pattern = "%{$search}%";
                        $searchQuery
                            ->whereLike('action', $pattern)
                            ->orWhereLike('module', $pattern)
                            ->orWhereLike('description', $pattern)
                            ->orWhereLike('subject_type', $pattern)
                            ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                                ->whereLike('name', $pattern))
                            ->orWhereHas('actor', fn (Builder $actorQuery) => $actorQuery
                                ->whereLike('name', $pattern));
                    });
                },
            )
            ->when(
                filled($filters['date_from'] ?? null),
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']),
            )
            ->when(
                filled($filters['date_to'] ?? null),
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']),
            )
            ->when(
                filled($filters['status'] ?? null),
                fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('logs.index', [
            'filters' => $filters,
            'logs' => $logs,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('logs.create', [
            'log' => new StaffLog,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $this->validatedAttributes($request);
        $attributes['actor_id'] = $request->user()->getKey();
        $attributes['subject_type'] = StaffLog::class;

        $log = DB::transaction(function () use ($attributes, $request): StaffLog {
            $log = StaffLog::query()->create($attributes);
            AuditLogger::record(
                $request->user(),
                'created',
                'staff_logs',
                "Created activity log #{$log->getKey()}.",
                $log,
            );

            return $log;
        });

        return to_route('admin.logs.show', $log)
            ->with('success', 'Activity log created.');
    }

    public function show(StaffLog $log): View
    {
        $log->load(['user', 'actor']);

        return view('logs.show', compact('log'));
    }

    public function edit(StaffLog $log): View
    {
        return view('logs.edit', [
            'log' => $log,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, StaffLog $log): RedirectResponse
    {
        $attributes = $this->validatedAttributes($request);

        DB::transaction(function () use ($attributes, $log, $request): void {
            $log->update($attributes);
            AuditLogger::record(
                $request->user(),
                'updated',
                'staff_logs',
                "Updated activity log #{$log->getKey()}.",
                $log,
            );
        });

        return to_route('admin.logs.show', $log)
            ->with('success', 'Activity log updated.');
    }

    public function destroy(Request $request, StaffLog $log): RedirectResponse
    {
        DB::transaction(function () use ($log, $request): void {
            AuditLogger::record(
                $request->user(),
                'deleted',
                'staff_logs',
                "Deleted activity log #{$log->getKey()}.",
                $log,
            );
            $log->delete();
        });

        return to_route('admin.logs.index')->with('success', 'Activity log deleted.');
    }

    /**
     * @return array{user_id: int, action: string, module: string, status: string, description: string}
     */
    private function validatedAttributes(Request $request): array
    {
        return $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'action' => ['required', 'string', 'max:40'],
            'module' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'description' => ['required', 'string', 'max:5000'],
        ]);
    }
}
