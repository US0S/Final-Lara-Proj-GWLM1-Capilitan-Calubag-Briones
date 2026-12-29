<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCertificateTypeRequest;
use App\Models\CertificateType;
use App\Models\StaffLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CertificateTypeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $certificateTypes = CertificateType::query()
            ->withCount('requests')
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search) {
                    $query->where(function (Builder $subQuery) use ($search) {
                        $subQuery
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                isset($filters['status']),
                fn (Builder $query) => $query->where(
                    'is_active',
                    $filters['status'] === 'active'
                )
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('certificates.types.index', compact(
            'certificateTypes',
            'filters'
        ));
    }

    public function create(): View
    {
        return view('certificates.types.create', [
            'certificateType' => new CertificateType([
                'fee' => 0,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(
        SaveCertificateTypeRequest $request
    ): RedirectResponse {
        DB::transaction(function () use ($request): void {
            $certificateType = CertificateType::query()->create(
                $request->validated()
            );

            $this->logAction(
                $request,
                'created',
                $certificateType
            );
        });

        return to_route('certificate-types.index')
            ->with('success', 'Certificate type created successfully.');
    }

    public function edit(CertificateType $certificate_type): View
    {
        return view('certificates.types.edit', [
            'certificateType' => $certificate_type,
        ]);
    }

    public function update(
        SaveCertificateTypeRequest $request,
        CertificateType $certificate_type
    ): RedirectResponse {
        DB::transaction(function () use (
            $request,
            $certificate_type
        ): void {
            $certificate_type->update($request->validated());

            $this->logAction(
                $request,
                'updated',
                $certificate_type
            );
        });

        return to_route('certificate-types.index')
            ->with('success', 'Certificate type updated successfully.');
    }

    public function destroy(
        Request $request,
        CertificateType $certificate_type
    ): RedirectResponse {
        abort_unless(
            $request->user()?->isAdmin()
                && $request->user()->is_active === true,
            403
        );

        $deleted = DB::transaction(function () use (
            $request,
            $certificate_type
        ): bool {
            $type = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail((int) $certificate_type->getKey());

            if (
                $type->requests()->exists()
                || $type->issuedCertificates()->exists()
                || $type->templateSetting()->exists()
                || $type->templateDraft()->exists()
                || $type->templateVersions()->exists()
            ) {
                return false;
            }

            $id = $type->getKey();
            $name = $type->name;

            $type->delete();

            StaffLog::query()->create([
                'actor_id' => $request->user()->getKey(),
                'action' => 'certificate_type.deleted',
                'subject_type' => CertificateType::class,
                'subject_id' => $id,
                'description' => "Deleted certificate type {$name}.",
            ]);

            return true;
        }, 3);

        if (! $deleted) {
            return to_route('certificate-types.index')
                ->with(
                    'error',
                    'This certificate type has existing records or templates and cannot be deleted. Deactivate it instead.'
                );
        }

        return to_route('certificate-types.index')
            ->with('success', 'Certificate type deleted successfully.');
    }

    private function logAction(
        Request $request,
        string $action,
        CertificateType $certificateType
    ): void {
        StaffLog::query()->create([
            'actor_id' => $request->user()->getKey(),
            'action' => "certificate_type.{$action}",
            'subject_type' => CertificateType::class,
            'subject_id' => $certificateType->getKey(),
            'description' => ucfirst($action)
                ." certificate type {$certificateType->name}.",
        ]);
    }
}
