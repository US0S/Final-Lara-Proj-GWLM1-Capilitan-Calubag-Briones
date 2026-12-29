<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCertificateTemplateRequest;
use App\Models\CertificateType;
use App\Models\User;
use App\Services\CertificatePlaceholderService;
use App\Services\CertificateTemplatePreviewService;
use App\Services\CertificateTemplatePublishingService;
use App\Services\CertificateTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CertificateTemplateController extends Controller
{
    public function __construct(
        private readonly CertificateTemplateService $templates,
        private readonly CertificateTemplatePublishingService $publisher,
        private readonly CertificatePlaceholderService $placeholders
    ) {}

    private function authorizeAdministrator(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user
                && $user->isAdmin()
                && $user->is_active === true,
            403,
            'Only active administrators can manage certificate templates.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeAdministrator($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:published,draft,unconfigured'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        $certificateTypes = CertificateType::query()
            ->with(['templateSetting', 'templateDraft'])
            ->withCount('templateVersions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($status === 'published', function ($query) {
                $query->whereHas('templateSetting');
            })
            ->when($status === 'draft', function ($query) {
                $query->whereHas('templateDraft');
            })
            ->when($status === 'unconfigured', function ($query) {
                $query
                    ->whereDoesntHave('templateSetting')
                    ->whereDoesntHave('templateDraft');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total_types' => CertificateType::count(),

            'published' => CertificateType::query()
                ->whereHas('templateSetting')
                ->count(),

            'drafts' => CertificateType::query()
                ->whereHas('templateDraft')
                ->count(),

            'unconfigured' => CertificateType::query()
                ->whereDoesntHave('templateSetting')
                ->whereDoesntHave('templateDraft')
                ->count(),
        ];

        return view(
            'certificates.templates.index',
            compact(
                'certificateTypes',
                'search',
                'status',
                'statistics'
            )
        );
    }

    public function edit(
        Request $request,
        CertificateType $certificate_type
    ): View {
        $this->authorizeAdministrator($request);

        $certificateType = $certificate_type->load([
            'templateSetting',
            'templateDraft',
        ]);

        $published = $certificateType->templateSetting;
        $draft = $certificateType->templateDraft;

        $defaults = [
            'template_name' => $certificateType->name,
            'template_code' => $certificateType->code,
            'barangay_name' => 'Barangay Bahaghari',
            'municipality' => null,
            'province' => null,
            'logo_path' => null,
            'seal_path' => null,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'title' => mb_strtoupper($certificateType->name),
            'body_template' => '',
            'editable_fields' => [],
            'signatory_name' => null,
            'signatory_position' => null,
            'second_signatory_name' => null,
            'second_signatory_position' => null,
        ];

        $templateData = array_replace(
            $defaults,
            $published?->toArray() ?? [],
            $draft->template_data ?? []
        );

        $baseVersion = (int) ($published->version ?? 0);

        $revisionToken = $draft?->revision_token;

        $draftHash = $draft
            ? $this->publisher->draftHash($draft->template_data)
            : null;

        $isStaleDraft = $draft
            && $draft->base_version !== $baseVersion;

        $automaticFields = $this->placeholders->automaticFields();

        $reservedFields = CertificatePlaceholderService::RESERVED_FIELDS;

        return view(
            'certificates.templates.edit',
            compact(
                'certificateType',
                'published',
                'draft',
                'templateData',
                'baseVersion',
                'revisionToken',
                'draftHash',
                'isStaleDraft',
                'automaticFields',
                'reservedFields'
            )
        );
    }

    public function saveDraft(
        SaveCertificateTemplateRequest $request,
        CertificateType $certificate_type
    ): RedirectResponse {
        $administrator = $this->authorizeAdministrator($request);

        $this->templates->saveDraft(
            $certificate_type,
            $administrator,
            $request->validated()
        );

        return to_route(
            'certificate-templates.edit',
            $certificate_type
        )->with(
            'success',
            'Template draft saved successfully. The published template remains unchanged.'
        );
    }

    public function discardDraft(
        Request $request,
        CertificateType $certificate_type
    ): RedirectResponse {
        $administrator = $this->authorizeAdministrator($request);

        $validated = $request->validate([
            'revision_token' => ['required', 'uuid'],
        ]);

        $discarded = $this->templates->discardDraft(
            $certificate_type,
            $administrator,
            $validated['revision_token']
        );

        return to_route(
            'certificate-templates.edit',
            $certificate_type
        )->with(
            'success',
            $discarded
                ? 'Template draft discarded successfully.'
                : 'There is no saved draft to discard.'
        );
    }

    public function publish(
        Request $request,
        CertificateType $certificate_type
    ): RedirectResponse {
        $administrator = $this->authorizeAdministrator($request);

        $validated = $request->validate([
            'draft_hash' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/D',
            ],

            'revision_token' => [
                'required',
                'uuid',
            ],

            'change_summary' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $published = $this->publisher->publish(
            $certificate_type,
            $administrator,
            $validated['draft_hash'],
            $validated['revision_token'],
            $validated['change_summary'] ?? null
        );

        return to_route(
            'certificate-templates.edit',
            $certificate_type
        )->with(
            'success',
            "Template version {$published->version} published successfully."
        );
    }

    public function preview(
        Request $request,
        CertificateType $certificate_type,
        CertificateTemplatePreviewService $previewService
    ): Response {
        $this->authorizeAdministrator($request);

        $draft = $certificate_type->templateDraft()->first();

        abort_unless(
            $draft !== null,
            404,
            'Save a template draft before previewing.'
        );

        $published = $certificate_type->templateSetting()->first();

        abort_if(
            $draft->base_version !== (int) ($published->version ?? 0),
            409,
            'This draft is outdated. Reload the template editor.'
        );

        return $previewService->preview(
            $certificate_type,
            $draft->template_data
        );
    }

    public function history(
        Request $request,
        CertificateType $certificate_type
    ): View {
        $this->authorizeAdministrator($request);

        $certificateType = $certificate_type->load('templateSetting');

        $versions = $certificateType
            ->templateVersions()
            ->with('publisher')
            ->orderByDesc('version')
            ->paginate(15)
            ->withQueryString();

        return view(
            'certificates.templates.history',
            compact('certificateType', 'versions')
        );
    }

    public function previewVersion(
        Request $request,
        CertificateType $certificate_type,
        int $version,
        CertificateTemplatePreviewService $previewService
    ): Response {
        $this->authorizeAdministrator($request);

        $templateVersion = $certificate_type
            ->templateVersions()
            ->where('version', $version)
            ->firstOrFail();

        return $previewService->preview(
            $certificate_type,
            $templateVersion->template_snapshot
        );
    }

    public function duplicateVersion(
        Request $request,
        CertificateType $certificate_type,
        int $version
    ): RedirectResponse {
        $administrator = $this->authorizeAdministrator($request);

        $validated = $request->validate([
            'destination_id' => [
                'required',
                'integer',
                'exists:certificate_types,id',
            ],
        ]);

        $destination = CertificateType::findOrFail(
            (int) $validated['destination_id']
        );

        $this->templates->duplicateTemplate(
            $certificate_type,
            $version,
            $destination,
            $administrator
        );

        return to_route(
            'certificate-templates.edit',
            $destination
        )->with(
            'success',
            'Template duplicated successfully. Review and customize the draft before publishing.'
        );
    }

    public function showVersion(
        Request $request,
        CertificateType $certificate_type,
        int $version
    ): View {
        $this->authorizeAdministrator($request);

        $certificateType = $certificate_type;

        $templateVersion = $certificateType
            ->templateVersions()
            ->with('publisher')
            ->where('version', $version)
            ->firstOrFail();

        $templateData = $templateVersion->template_snapshot;

        $destinationTypes = CertificateType::query()
            ->where('id', '!=', $certificateType->getKey())
            ->whereDoesntHave('templateDraft')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view(
            'certificates.templates.version',
            compact(
                'certificateType',
                'templateVersion',
                'templateData',
                'destinationTypes'
            )
        );
    }
}
