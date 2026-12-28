<?php

namespace Tests\Feature;

use App\Models\CertificateTemplateSetting;
use App\Models\CertificateTemplateVersion;
use App\Models\CertificateType;
use App\Models\User;
use App\Services\CertificateTemplatePublishingService;
use App\Services\CertificateTemplateService;
use Database\Seeders\CertificateTemplateSeeder;
use Database\Seeders\CertificateTemplateWordingSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CertificateTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private CertificateType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->staff = User::where('role', 'staff')->firstOrFail();

        $this->type = CertificateType::create([
            'code' => 'QA-TEMPLATE',
            'name' => 'Template Test',
            'fee' => 0,
            'is_active' => true,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return array_replace([
            'template_name' => 'Template Test',
            'barangay_name' => 'Barangay Bahaghari',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'title' => 'TEMPLATE TEST',
            'body_template' => '<p>{{ resident_name }}: {{ purpose }}</p>',
            'editable_fields' => ['purpose'],
            'base_version' => 0,
        ], $overrides);
    }

    private function saveDraft(array $overrides = [])
    {
        return app(CertificateTemplateService::class)
            ->saveDraft($this->type, $this->admin, $this->data($overrides));
    }

    private function publishDraft($draft)
    {
        $service = app(CertificateTemplatePublishingService::class);

        return $service->publish(
            $this->type,
            $this->admin,
            $service->draftHash($draft->template_data),
            $draft->revision_token,
            'Automated test publication'
        );
    }

    public function test_guest_cannot_manage_templates(): void
    {
        $this->get(route('certificate-templates.index'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_manage_templates(): void
    {
        $this->actingAs($this->staff);

        $this->get(route('certificate-templates.index'))
            ->assertForbidden();

        $this->put(route('certificate-templates.save-draft', $this->type), $this->data())
            ->assertForbidden();

        $this->post(route('certificate-templates.publish', $this->type))
            ->assertForbidden();

        $this->delete(route('certificate-templates.discard-draft', $this->type))
            ->assertForbidden();
    }

    public function test_admin_can_access_templates(): void
    {
        $this->actingAs($this->admin)
            ->get(route('certificate-templates.index'))
            ->assertOk();
    }

    public function test_draft_does_not_publish_template(): void
    {
        $draft = $this->saveDraft();

        $this->assertNotEmpty($draft->revision_token);
        $this->assertFalse($this->type->templateSetting()->exists());
        $this->assertTrue($this->type->templateDraft()->exists());
    }

    public function test_draft_can_be_discarded(): void
    {
        $draft = $this->saveDraft();

        app(CertificateTemplateService::class)->discardDraft(
            $this->type,
            $this->admin,
            $draft->revision_token
        );

        $this->assertFalse($this->type->templateDraft()->exists());
    }

    public function test_publication_preserves_previous_version(): void
    {
        $first = $this->publishDraft($this->saveDraft());

        $this->assertSame(1, (int) $first->version);

        $second = $this->publishDraft($this->saveDraft([
            'base_version' => 1,
            'title' => 'UPDATED TEMPLATE',
        ]));

        $this->assertSame(2, (int) $second->version);
        $this->assertSame(2, $this->type->templateVersions()->count());
        $this->assertFalse($this->type->templateDraft()->exists());

        $old = $this->type->templateVersions()
            ->where('version', 1)->firstOrFail();

        $this->assertSame('TEMPLATE TEST', $old->template_snapshot['title']);
        $this->assertSame('UPDATED TEMPLATE', $second->title);
    }

    public function test_stale_revision_is_rejected(): void
    {
        $first = $this->saveDraft();

        $second = $this->saveDraft([
            'revision_token' => $first->revision_token,
            'title' => 'NEW DRAFT',
        ]);

        $this->assertNotSame(
            $first->revision_token,
            $second->revision_token
        );

        $this->expectException(ValidationException::class);

        $this->saveDraft([
            'revision_token' => $first->revision_token,
        ]);
    }

    public function test_unknown_placeholder_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->saveDraft([
            'body_template' => '<p>{{ unknown_field }}</p>',
            'editable_fields' => [],
        ]);
    }

    public function test_protected_custom_field_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->saveDraft([
            'body_template' => '<p>{{ resident_name }}</p>',
            'editable_fields' => ['resident_name'],
        ]);
    }

    public function test_unsafe_html_is_removed(): void
    {
        $draft = $this->saveDraft([
            'body_template' => '<p onclick="alert(1)">{{ resident_name }}: {{ purpose }}</p><script>alert(1)</script>',
        ]);

        $body = $draft->template_data['body_template'];

        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringContainsString('{{ resident_name }}', $body);
    }

    public function test_duplication_creates_unpublished_draft(): void
    {
        $this->publishDraft($this->saveDraft());

        $destination = CertificateType::create([
            'code' => 'QA-COPY',
            'name' => 'Copied Certificate',
            'fee' => 0,
            'is_active' => true,
        ]);

        $draft = app(CertificateTemplateService::class)
            ->duplicateTemplate(
                $this->type,
                1,
                $destination,
                $this->admin
            );

        $this->assertSame('QA-COPY', $draft->template_data['template_code']);
        $this->assertSame('Copied Certificate', $draft->template_data['template_name']);
        $this->assertFalse($destination->templateSetting()->exists());
        $this->assertSame(1, $this->type->templateVersions()->count());
    }

    public function test_missing_historical_version_returns_404(): void
    {
        $this->actingAs($this->admin)
            ->get(route('certificate-templates.show-version', [$this->type, 999]))
            ->assertNotFound();
    }

    public function test_template_seeder_preserves_published_history(): void
    {
        foreach (['BC', 'CR', 'CI', 'GM', 'FTJ', 'BP', 'SP', 'SC', 'TR', 'CO'] as $code) {
            CertificateType::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $code,
                    'fee' => 0,
                    'is_active' => true,
                ]
            );
        }

        $this->seed(CertificateTemplateSeeder::class);

        $this->assertDatabaseCount('certificate_template_settings', 10);
        $this->assertDatabaseCount('certificate_template_versions', 10);

        $before = CertificateTemplateVersion::orderBy('id')
            ->get()->toArray();

        $settings = CertificateTemplateSetting::orderBy('id')
            ->get()->toArray();

        $this->seed(CertificateTemplateSeeder::class);
        $this->seed(CertificateTemplateWordingSeeder::class);

        $this->assertSame(
            $before,
            CertificateTemplateVersion::orderBy('id')
                ->get()->toArray()
        );

        $this->assertSame(
            $settings,
            CertificateTemplateSetting::orderBy('id')
                ->get()->toArray()
        );
    }
}
