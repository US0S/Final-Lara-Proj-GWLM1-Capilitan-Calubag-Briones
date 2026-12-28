<?php

namespace App\Services;

use App\Models\CertificateType;
use App\Models\CertificateTemplateDraft;
use App\Models\StaffLog;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateTemplateService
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

    public function __construct(
        private readonly CertificateTemplateSanitizer $sanitizer,
        private readonly CertificateAssetService $assets
    ) {
    }

    public function saveDraft(
        CertificateType $certificateType,
        User $administrator,
        array $data
    ): CertificateTemplateDraft {
        $this->authorizeAdministrator($administrator);

        return DB::transaction(function () use (
            $certificateType,
            $administrator,
            $data
        ) {
            $type = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail($certificateType->getKey());

            $published = $type->templateSetting()->first();

            $currentVersion = (int) ($published?->version ?? 0);

            if (
                ! array_key_exists('base_version', $data)
                || (int) $data['base_version'] !== $currentVersion
            ) {
                throw ValidationException::withMessages([
                    'base_version' =>
                        'The published template has changed. Reload the editor before saving.',
                ]);
            }

            $draft = $type->templateDraft()->first();

            $this->verifyRevision(
                $draft,
                $data['revision_token'] ?? null
            );

            if (
                $draft
                && $draft->base_version !== $currentVersion
            ) {
                throw ValidationException::withMessages([
                    'base_version' =>
                        'This draft is outdated. Discard it and reopen the latest published template.',
                ]);
            }

            $templateData = array_replace(
                $this->defaultTemplateData($type),
                $published
                    ? Arr::only(
                        $published->toArray(),
                        array_merge(
                            self::EDITABLE_ATTRIBUTES,
                            ['logo_path', 'seal_path']
                        )
                    )
                    : [],
                $draft?->template_data ?? [],
                Arr::only($data, self::EDITABLE_ATTRIBUTES)
            );

            // Apply image changes to the draft only.
            foreach (['logo', 'seal'] as $asset) {
                $upload = $data[$asset.'_image'] ?? null;
                $remove = (bool) ($data['remove_'.$asset] ?? false);

                if ($upload !== null && $remove) {
                    throw ValidationException::withMessages([
                        $asset.'_image' =>
                            'Choose either replacement or removal, not both.',
                    ]);
                }

                if ($upload !== null) {
                    if (! $upload instanceof \Illuminate\Http\UploadedFile) {
                        throw ValidationException::withMessages([
                            $asset.'_image' => 'Invalid image upload.',
                        ]);
                    }

                    $templateData[$asset.'_path'] =
                        $this->assets->store($upload);
                } elseif ($remove) {
                    $templateData[$asset.'_path'] = null;
                }
            }

            $templateData['body_template'] =
                $this->sanitizer->sanitize(
                    $templateData['body_template']
                );

            $templateData['editable_fields'] = array_values(
                $templateData['editable_fields'] ?? []
            );

            app(CertificatePlaceholderService::class)->validate(
                $templateData['body_template'],
                $templateData['editable_fields']
            );

            $templateData['template_code'] = $type->code;

            if (! $draft) {
                $draft = new CertificateTemplateDraft([
                    'certificate_type_id' => $type->getKey(),
                    'created_by' => $administrator->getKey(),
                ]);
            }

            $draft->fill([
                'base_version' => $currentVersion,
                'revision_token' => (string) Str::uuid(),
                'template_data' => $templateData,
                'updated_by' => $administrator->getKey(),
            ]);

            $draft->save();

            $this->logAction(
                $administrator,
                $type,
                'draft_saved',
                "Saved template draft for {$type->name}."
            );

            return $draft->refresh();
        }, 3);
    }

    public function duplicateTemplate(
        CertificateType $source,
        int $version,
        CertificateType $destination,
        User $administrator
    ): CertificateTemplateDraft {
        $this->authorizeAdministrator($administrator);

        return DB::transaction(function () use (
            $source,
            $version,
            $destination,
            $administrator
        ) {
            $target = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail($destination->getKey());

            if ($source->getKey() === $target->getKey()) {
                throw ValidationException::withMessages([
                    'destination_id' =>
                        'Select a different certificate type.',
                ]);
            }

            if ($target->templateDraft()->exists()) {
                throw ValidationException::withMessages([
                    'destination_id' =>
                        'The destination already has a saved draft.',
                ]);
            }

            $sourceVersion = $source->templateVersions()
                ->where('version', $version)
                ->firstOrFail();

            $data = array_replace(
                $this->defaultTemplateData($target),
                Arr::only(
                    $sourceVersion->template_snapshot,
                    array_merge(
                        self::EDITABLE_ATTRIBUTES,
                        ['logo_path', 'seal_path']
                    )
                )
            );

            $data['template_name'] = $target->name;
            $data['template_code'] = $target->code;
            $data['title'] = mb_strtoupper($target->name);

            $data['body_template'] =
                $this->sanitizer->sanitize(
                    $data['body_template']
                );

            $data['editable_fields'] = array_values(
                $data['editable_fields'] ?? []
            );

            app(CertificatePlaceholderService::class)->validate(
                $data['body_template'],
                $data['editable_fields']
            );

            foreach (['logo_path', 'seal_path'] as $field) {
                if (
                    $data[$field] !== null
                    && !$this->assets->exists($data[$field])
                ) {
                    throw ValidationException::withMessages([
                        'destination_id' =>
                            'A source branding image is unavailable.',
                    ]);
                }
            }

            $published = $target->templateSetting()->first();

            $draft = CertificateTemplateDraft::create([
                'certificate_type_id' => $target->getKey(),
                'base_version' => (int) ($published?->version ?? 0),
                'revision_token' => (string) Str::uuid(),
                'template_data' => $data,
                'created_by' => $administrator->getKey(),
                'updated_by' => $administrator->getKey(),
            ]);

            $this->logAction(
                $administrator,
                $target,
                'duplicated',
                "Duplicated {$source->code} V{$version} into {$target->code} as a draft."
            );

            return $draft->refresh();
        }, 3);
    }

    public function discardDraft(
        CertificateType $certificateType,
        User $administrator,
        ?string $expectedRevision = null
    ): bool {
        $this->authorizeAdministrator($administrator);

        return DB::transaction(function () use (
            $certificateType,
            $administrator,
            $expectedRevision
        ) {
            $type = CertificateType::query()
                ->lockForUpdate()
                ->findOrFail($certificateType->getKey());

            $draft = $type->templateDraft()->first();

            $this->verifyRevision(
                $draft,
                $expectedRevision
            );

            if (! $draft) {
                return false;
            }

            $draft->delete();

            $this->logAction(
                $administrator,
                $type,
                'draft_discarded',
                "Discarded template draft for {$type->name}."
            );

            return true;
        }, 3);
    }

    private function verifyRevision(
        ?CertificateTemplateDraft $draft,
        mixed $expectedRevision
    ): void {
        if (! $draft) {
            if (
                $expectedRevision !== null
                && $expectedRevision !== ''
            ) {
                throw ValidationException::withMessages([
                    'revision_token' =>
                        'The draft no longer exists. Reload the editor before continuing.',
                ]);
            }

            return;
        }

        if (
            ! is_string($expectedRevision)
            || $expectedRevision === ''
            || ! hash_equals(
                (string) $draft->revision_token,
                $expectedRevision
            )
        ) {
            throw ValidationException::withMessages([
                'revision_token' =>
                    'The draft has changed. Reload the editor before continuing.',
            ]);
        }
    }

    private function defaultTemplateData(
        CertificateType $type
    ): array {
        return [
            'template_name' => $type->name,
            'template_code' => $type->code,
            'barangay_name' => 'Barangay Bahaghari',
            'municipality' => null,
            'province' => null,
            'logo_path' => null,
            'seal_path' => null,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'title' => mb_strtoupper($type->name),
            'body_template' => '',
            'editable_fields' => [],
            'signatory_name' => null,
            'signatory_position' => null,
            'second_signatory_name' => null,
            'second_signatory_position' => null,
        ];
    }

    private function authorizeAdministrator(
        User $administrator
    ): void {
        abort_unless(
            $administrator->isAdmin()
                && $administrator->is_active === true,
            403,
            'Only active administrators can manage certificate templates.'
        );
    }

    private function logAction(
        User $administrator,
        CertificateType $type,
        string $action,
        string $description
    ): void {
        StaffLog::query()->create([
            'actor_id' => $administrator->getKey(),
            'action' => "certificate_template.{$action}",
            'subject_type' => CertificateType::class,
            'subject_id' => $type->getKey(),
            'description' => $description,
        ]);
    }
}
