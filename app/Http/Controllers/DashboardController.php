<?php

namespace App\Http\Controllers;

use App\Models\CertificateRequest;
use App\Models\Household;
use App\Models\PasswordResetRequest;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\StaffLog;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const ADMIN_CACHE_KEY = 'dashboard.admin.metrics';

    private const STAFF_CACHE_KEY = 'dashboard.staff.metrics';

    public function index(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $cacheKey = $isAdmin ? self::ADMIN_CACHE_KEY : self::STAFF_CACHE_KEY;
        $metrics = Cache::remember(
            $cacheKey,
            now()->addMinutes(5),
            fn (): array => $isAdmin ? $this->adminMetrics() : $this->staffMetrics(),
        );

        return view('dashboard', compact('isAdmin', 'metrics'));
    }

    public static function clearCache(): void
    {
        Cache::forget(self::ADMIN_CACHE_KEY);
        Cache::forget(self::STAFF_CACHE_KEY);
    }

    public function __invoke(Request $request): Response
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereLike('email', $email)
            ->whereNull('accepted_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        return Inertia::render('Dashboard', [
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminMetrics(): array
    {
        $residentCount = $this->residentCount();
        $householdCount = $this->householdCount();
        $pendingCertificateCount = $this->pendingCertificateCount();
        $pendingResetRequests = $this->pendingResetRequests();
        $staffCount = $this->hasColumns('users', ['role'])
            ? User::query()->where('role', 'staff')->count()
            : 0;
        $releasedCertificates = $this->releasedCertificateCount();

        return [
            'kpis' => [
                $this->kpi('Total Residents', $residentCount, 'Registered resident records'),
                $this->kpi('Total Households', $householdCount, 'Household records'),
                $this->kpi('Pending Certificate Requests', $pendingCertificateCount, 'Awaiting staff action', 'gold'),
                $this->kpi('Pending Password Reset Requests', $this->pendingResetCount(), 'Awaiting administrator review', 'gold'),
                $this->kpi('Total Staff Accounts', $staffCount, 'Active and inactive staff accounts'),
                $this->kpi('Released Certificates', $releasedCertificates, 'Completed certificate requests'),
            ],
            'charts' => $this->chartData(),
            'recentActivity' => $this->recentActivity(),
            'pendingResetRequests' => $pendingResetRequests,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function staffMetrics(): array
    {
        $voterMetrics = $this->voterCount();

        return [
            'kpis' => [
                $this->kpi('Total Residents', $this->residentCount(), 'Registered resident records'),
                $this->kpi('Total Households', $this->householdCount(), 'Household records'),
                $this->kpi($voterMetrics['label'], $voterMetrics['value'], $voterMetrics['note']),
                $this->kpi('Pending Certificate Requests', $this->pendingCertificateCount(), 'Awaiting staff action', 'gold'),
                $this->kpi('Released Certificates', $this->releasedCertificateCount(), 'Completed certificate requests'),
            ],
            'charts' => $this->chartData(),
            'recentResidents' => $this->recentResidents(),
        ];
    }

    /**
     * @return array{label: string, value: int, note: string}
     */
    private function voterCount(): array
    {
        if ($this->hasColumns('residents', ['is_registered_voter'])) {
            return [
                'label' => 'Registered Voters',
                'value' => Resident::query()->where('is_registered_voter', true)->count(),
                'note' => 'Residents marked as registered voters',
            ];
        }

        return [
            'label' => 'Active Residents',
            'value' => $this->hasColumns('residents', ['residency_status'])
                ? Resident::query()->where('residency_status', 'active')->count()
                : 0,
            'note' => 'Residents with active residency status',
        ];
    }

    /**
     * @return array{
     *     residentsByPurok: array{labels: array<int, string>, values: array<int, int>, total: int},
     *     statusBreakdown: array{title: string, labels: array<int, string>, values: array<int, int>, total: int}
     * }
     */
    private function chartData(): array
    {
        $purokRows = $this->hasColumns('puroks', ['id', 'name'])
            && $this->hasColumns('households', ['purok_id'])
            && $this->hasColumns('residents', ['household_id'])
            ? Purok::query()->withCount('residents')->orderBy('name')->get(['id', 'name'])
            : collect();

        $purokLabels = $purokRows->pluck('name')->map(fn ($name): string => (string) $name)->all();
        $purokValues = $purokRows->pluck('residents_count')->map(fn ($count): int => (int) $count)->all();

        $certificateStatuses = $this->hasColumns('certificate_requests', ['status'])
            ? CertificateRequest::query()->pluck('status')
                ->filter(fn ($status): bool => is_string($status) && trim($status) !== '')
                ->countBy()
            : collect();

        if ($certificateStatuses->isNotEmpty()) {
            $statusTitle = 'Certificate Requests by Status';
        } else {
            $certificateStatuses = $this->hasColumns('residents', ['residency_status'])
                ? Resident::query()->pluck('residency_status')
                    ->filter(fn ($status): bool => is_string($status) && trim($status) !== '')
                    ->countBy()
                : collect();
            $statusTitle = 'Resident Status Breakdown';
        }

        $statusLabels = $certificateStatuses->keys()
            ->map(fn ($status): string => Str::of((string) $status)->replace(['_', '-'], ' ')->title()->toString())
            ->values()
            ->all();
        $statusValues = $certificateStatuses->values()->map(fn ($count): int => (int) $count)->all();

        return [
            'residentsByPurok' => [
                'labels' => $purokLabels,
                'values' => $purokValues,
                'total' => array_sum($purokValues),
            ],
            'statusBreakdown' => [
                'title' => $statusTitle,
                'labels' => $statusLabels,
                'values' => $statusValues,
                'total' => array_sum($statusValues),
            ],
        ];
    }

    /**
     * @return array<int, array{actor: string, action: string, description: string, date: string}>
     */
    private function recentActivity(): array
    {
        if (! $this->hasColumns('staff_logs', ['actor_id', 'action', 'description', 'created_at'])) {
            return [];
        }

        return StaffLog::query()
            ->with('actor')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (StaffLog $log): array => [
                'actor' => $log->actor_id === null ? 'Former account' : $log->actor->name,
                'action' => Str::of($log->action)->replace(['.', '_'], ' ')->title()->toString(),
                'description' => $log->description,
                'date' => $log->created_at?->timezone('Asia/Manila')->format('M j, Y g:i A') ?? '—',
            ])
            ->all();
    }

    /**
     * @return array<int, array{email: string, requestedAt: string}>
     */
    private function pendingResetRequests(): array
    {
        if (! $this->hasColumns('password_reset_requests', ['email', 'status', 'created_at'])) {
            return [];
        }

        return PasswordResetRequest::query()
            ->where('status', PasswordResetRequest::STATUS_PENDING)
            ->latest()
            ->limit(5)
            ->get(['email', 'created_at'])
            ->map(fn (PasswordResetRequest $request): array => [
                'email' => $request->email,
                'requestedAt' => $request->created_at?->timezone('Asia/Manila')->format('M j, Y g:i A') ?? '—',
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, code: string, date: string}>
     */
    private function recentResidents(): array
    {
        if (! $this->hasColumns('residents', ['first_name', 'last_name', 'created_at'])) {
            return [];
        }

        $columns = ['id', 'first_name', 'last_name', 'created_at'];
        if ($this->hasColumns('residents', ['resident_code'])) {
            $columns[] = 'resident_code';
        }

        return Resident::query()
            ->latest()
            ->limit(8)
            ->get($columns)
            ->map(fn (Resident $resident): array => [
                'name' => trim($resident->first_name.' '.$resident->last_name),
                'code' => (string) ($resident->resident_code ?? '—'),
                'date' => $resident->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—',
            ])
            ->all();
    }

    private function residentCount(): int
    {
        return Schema::hasTable('residents') ? Resident::query()->count() : 0;
    }

    private function householdCount(): int
    {
        return Schema::hasTable('households') ? Household::query()->count() : 0;
    }

    private function pendingCertificateCount(): int
    {
        return $this->hasColumns('certificate_requests', ['status'])
            ? CertificateRequest::query()->where('status', 'pending')->count()
            : 0;
    }

    private function pendingResetCount(): int
    {
        return $this->hasColumns('password_reset_requests', ['status'])
            ? PasswordResetRequest::query()->where('status', PasswordResetRequest::STATUS_PENDING)->count()
            : 0;
    }

    private function releasedCertificateCount(): int
    {
        $hasStatus = $this->hasColumns('certificate_requests', ['status']);
        $hasReleasedAt = $this->hasColumns('certificate_requests', ['released_at']);

        if (! $hasStatus && ! $hasReleasedAt) {
            return 0;
        }

        return CertificateRequest::query()
            ->where(function (Builder $query) use ($hasStatus, $hasReleasedAt): void {
                if ($hasStatus) {
                    $query->where('status', 'released');
                }

                if ($hasReleasedAt) {
                    $hasStatus
                        ? $query->orWhereNotNull('released_at')
                        : $query->whereNotNull('released_at');
                }
            })
            ->count();
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasColumns(string $table, array $columns): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{label: string, display: string, note: string, tone: string}
     */
    private function kpi(string $label, int|string $value, string $note, string $tone = 'green'): array
    {
        return [
            'label' => $label,
            'display' => is_int($value) ? number_format($value) : $value,
            'note' => $note,
            'tone' => $tone,
        ];
    }
}
