<?php

namespace App\Services;

use App\Http\Requests\SaveCertificateTemplateRequest;
use App\Models\CertificateTemplateSetting;
use App\Models\CertificateTemplateVersion;
use App\Models\CertificateType;
use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CertificateTemplatePublishingService
{
    private const EDITABLE_ATTRIBUTES = [
        'template_name',
        'barangay_name',
        'municipality',
        'province',
        'paper_size',
        'orientation',
        'title',
        'body_template',
        'editable_fields',
        'signatory_name',
        'signatory_position',
        'second_signatory_name',
        'second_signatory_position',
    ];

    private const SNAPSHOT_ATTRIBUTES = [
        'template_name',
        'template_code',
        'version',
        'barangay_name',
        'municipality',
        'province',
        'logo_path',
        'seal_path',
        'paper_size',
        'orientation',
        'title',
        'body_template',
        'editable_fields',
        'signatory_name',
        'signatory_position',
        'second_signatory_name',
        'second_signatory_position',
        'is_active',
    ];

    public function __construct(
        private readonly CertificateTemplateSanitizer $sanitizer,
        private readonly CertificatePlaceholderService $placeholders,
        private readonly CertificateAssetService $assets
    ) {}

    public function publish(
        CertificateType $certificateType,
        User $administrator,
        string $expectedDraftHash,
        string $expectedRevision,
        ?string $changeSummary = null
    ): CertificateTemplateSetting {
        abort_unless(
            $administrator->isAdmin()
                && $administrator->is_active === true,
            403,
            'Only active administrators can publish certificate templates.'
        );

        Validator::make([
            'draft_hash' => $expectedDraftHash,
            'revision_token' => $expectedRevision,
            'change_summary' => $changeSummary,
        ], [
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
        ])->validate();

        return DB::transaction(function () use (
            $certificateType,
            $administrator,
            $expectedDraftHash,
            $expectedRevision,
            $changeSummary
        ) {
            $type = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail((int) $certificateType->getKey());

            $published = $type->templateSetting()->first();

            $draft = $type->templateDraft()->first();

            if (! $draft) {
                throw ValidationException::withMessages([
                    'template' => 'There is no saved draft to publish.',
                ]);
            }

            if (! hash_equals(
                (string) $draft->revision_token,
                $expectedRevision
            )) {
                throw ValidationException::withMessages([
                    'revision_token' => 'The draft revision has changed. Reload and review it before publishing.',
                ]);
            }

            if (! hash_equals(
                $this->draftHash($draft->template_data),
                $expectedDraftHash
            )) {
                throw ValidationException::withMessages([
                    'template' => 'The draft content has changed. Reload and review it before publishing.',
                ]);
            }

            $currentVersion = (int) (
                $published->version ?? 0
            );

            if ($draft->base_version !== $currentVersion) {
                throw ValidationException::withMessages([
                    'base_version' => 'The draft is outdated. Reload the latest published template.',
                ]);
            }

            $data = Arr::only(
                $draft->template_data,
                self::EDITABLE_ATTRIBUTES
            );

            $data['base_version'] = $currentVersion;

            $formRequest = new SaveCertificateTemplateRequest;

            $data = Validator::make(
                $data,
                $formRequest->rules(),
                $formRequest->messages()
            )->validate();

            unset(
                $data['base_version'],
                $data['revision_token']
            );

            $data['body_template'] =
                $this->sanitizer->sanitize(
                    $data['body_template']
                );

            $data['editable_fields'] =
                $data['editable_fields'] ?? [];

            $this->placeholders->validate(
                $data['body_template'],
                $data['editable_fields']
            );

            // Validate saved draft assets before publication.
            $assetPaths = [];

            foreach (['logo_path', 'seal_path'] as $field) {
                $path = $draft->template_data[$field] ?? null;

                if ($path !== null && (
                    ! is_string($path)
                    || ! $this->assets->exists($path)
                )) {
                    throw ValidationException::withMessages([
                        $field => 'The saved image is invalid or missing. Replace or remove it before publishing.',
                    ]);
                }

                $assetPaths[$field] = $path;
            }

            // Preserve and verify existing published history.
            if ($published) {
                $existingVersion = $type->templateVersions()
                    ->where('version', $currentVersion)
                    ->first();

                $currentSnapshot = $this->snapshot($published);

                if (! $existingVersion) {
                    CertificateTemplateVersion::query()->create([
                        'certificate_type_id' => $type->getKey(),
                        'version' => $currentVersion,
                        'template_snapshot' => $currentSnapshot,
                        'published_by' => null,
                        'published_at' => null,
                        'change_summary' => 'Existing published template preserved before publishing a new version.',
                    ]);
                } elseif (
                    $this->canonicalSnapshot(
                        $existingVersion->template_snapshot
                    ) !== $this->canonicalSnapshot(
                        $currentSnapshot
                    )
                ) {
                    throw ValidationException::withMessages([
                        'template' => 'Published template history does not match the current configuration. Reconciliation is required.',
                    ]);
                }
            }

            $latestVersion = (int) $type->templateVersions()
                ->max('version');

            $nextVersion = max(
                $currentVersion,
                $latestVersion
            ) + 1;

            $attributes = array_merge($data, [
                'certificate_type_id' => $type->getKey(),
                'template_code' => $type->code,
                'version' => $nextVersion,

                // Publish validated draft assets.
                'logo_path' => $assetPaths['logo_path'],
                'seal_path' => $assetPaths['seal_path'],

                'is_active' => $published->is_active ?? true,
            ]);

            if ($published) {
                $published->fill($attributes);
                $published->save();
            } else {
                $published =
                    CertificateTemplateSetting::query()
                        ->create($attributes);
            }

            $published->refresh();

            CertificateTemplateVersion::query()->create([
                'certificate_type_id' => $type->getKey(),
                'version' => $nextVersion,
                'template_snapshot' => $this->snapshot($published),
                'published_by' => $administrator->getKey(),
                'published_at' => now(),
                'change_summary' => $changeSummary
                    ?: "Published template version {$nextVersion}.",
            ]);

            $draft->delete();

            StaffLog::query()->create([
                'actor_id' => $administrator->getKey(),
                'action' => 'certificate_template.published',
                'subject_type' => CertificateType::class,
                'subject_id' => $type->getKey(),
                'description' => "Published version {$nextVersion} of {$type->name}.",
            ]);

            return $published;
        }, 3);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function draftHash(array $data): string
    {
        return hash(
            'sha256',
            json_encode(
                $this->canonicalSnapshot($data),
                JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            )
        );
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function canonicalSnapshot(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data, SORT_STRING);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonicalSnapshot($value);
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(
        CertificateTemplateSetting $template
    ): array {
        $snapshot = $template->only(
            self::SNAPSHOT_ATTRIBUTES
        );

        $snapshot['editable_fields'] =
            $snapshot['editable_fields'] ?? [];

        return $snapshot;
    }
}
