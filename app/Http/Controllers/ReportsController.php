<?php

namespace App\Http\Controllers;

use App\Models\CertificateRequest;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportsController extends Controller
{
    private const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'released' => 'Released',
        'rejected' => 'Rejected',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = CertificateRequest::query()
            ->with(['resident.household', 'certificateType'])
            ->when(
                filled($filters['date_from'] ?? null),
                fn (Builder $builder) => $builder->whereDate('requested_at', '>=', $filters['date_from']),
            )
            ->when(
                filled($filters['date_to'] ?? null),
                fn (Builder $builder) => $builder->whereDate('requested_at', '<=', $filters['date_to']),
            )
            ->when(
                filled($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where('status', $filters['status']),
            )
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $builder) use ($filters): void {
                    $search = trim((string) $filters['search']);
                    $builder->where(function (Builder $searchQuery) use ($search): void {
                        $pattern = "%{$search}%";
                        $searchQuery
                            ->whereLike('control_number', $pattern)
                            ->orWhereLike('purpose', $pattern)
                            ->orWhereHas('resident', fn (Builder $residentQuery) => $residentQuery
                                ->whereLike('first_name', $pattern)
                                ->orWhereLike('last_name', $pattern)
                                ->orWhereLike('resident_code', $pattern))
                            ->orWhereHas('certificateType', fn (Builder $typeQuery) => $typeQuery
                                ->whereLike('name', $pattern));
                    });
                },
            );

        $total = (clone $query)->count();
        $statusCounts = collect(self::STATUSES)->mapWithKeys(
            fn (string $label, string $status): array => [
                $status => (clone $query)->where('status', $status)->count(),
            ],
        );
        $requests = $query
            ->latest('requested_at')
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', [
            'filters' => $filters,
            'requests' => $requests,
            'statuses' => self::STATUSES,
            'statusCounts' => $statusCounts,
            'total' => $total,
        ]);
    }

    public function print(Request $request): Response
    {
        AuditLogger::record(
            $request->user(),
            'printed',
            'reports',
            'Printed the certificate request report.',
        );

        return response()->noContent();
    }
}
