<?php

namespace App\Http\Controllers;

use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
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
                            ->orWhereLike('description', $pattern)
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

    public function show(StaffLog $log): View
    {
        $log->load(['user', 'actor']);

        return view('logs.show', compact('log'));
    }
}
