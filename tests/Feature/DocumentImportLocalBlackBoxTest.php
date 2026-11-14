<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentImportLocalBlackBoxTest extends TestCase
{
    /**
     * Black-Box Scenario 1: User creates new manuscript from Panel Riset via local file upload.
     * The manuscript information (title, HTML, initial version, audit log) is automatically persisted in the program.
     */
    public function test_black_box_create_manuscript_from_panel_via_local_file_upload(): void
    {
        $uniqueTag = 'BBPanel'.uniqid();
        $mdContent = "# Evaluasi Model Bahasa Besar {$uniqueTag}\n\nPengujian benchmark penalaran logika pada korpus berbahasa Indonesia.\n\n## Hasil Evaluasi\nAkurasi mencapai 89.4%.";
        $file = UploadedFile::fake()->createWithContent("evaluasi_llm_{$uniqueTag}.md", $mdContent);

        $response = $this->post('/panel/documents', [
            'file' => $file,
            'restricted_mode' => 'none',
        ]);

        $doc = Document::where('title', 'like', "%Evaluasi Model Bahasa Besar {$uniqueTag}%")->latest()->first();
        $this->assertNotNull($doc);
        $this->assertEquals(1, $doc->current_version);
        $this->assertStringContainsString('89.4%', $doc->content_html);

        $response->assertRedirect("/editor?doc={$doc->uuid}");
        $response->assertSessionHas('success');

        // Verify initial version snapshot in program database
        $version = DocumentVersion::where('document_id', $doc->id)->first();
        $this->assertNotNull($version);
        $this->assertEquals(1, $version->version_number);
        $this->assertStringContainsString("evaluasi_llm_{$uniqueTag}.md", $version->change_summary);

        // Verify audit event
        $audit = AuditEvent::where('document_id', $doc->id)->first();
        $this->assertNotNull($audit);
        $this->assertEquals('document_imported', $audit->event_type);
        $this->assertEquals('local_import', $audit->details['source']);
        $this->assertEquals("evaluasi_llm_{$uniqueTag}.md", $audit->details['original_name']);
    }

    /**
     * Black-Box Scenario 2: When in editor with a newly created document, user imports a local file.
     * All information from user's file is automatically updated and persisted in program database.
     */
    public function test_black_box_import_local_file_into_active_document(): void
    {
        $initialDoc = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Draf Riset Kosong Sebelum Impor',
            'content_html' => '<p>Draf awal sebelum diimpor.</p>',
            'current_version' => 1,
        ]);

        DocumentVersion::create([
            'document_id' => $initialDoc->id,
            'version_number' => 1,
            'title' => $initialDoc->title,
            'content_html' => $initialDoc->content_html,
            'author' => 'Dr. Peneliti',
            'change_summary' => 'Inisiasi draf awal',
        ]);

        $htmlContent = '<h1>Simulasi Dinamika Fluida Komputasi</h1><p>Analisis aliran turbulen menggunakan OpenFOAM.</p>';
        $file = UploadedFile::fake()->createWithContent('simulasi_fluida.html', $htmlContent);

        $response = $this->postJson("/api/documents/server/{$initialDoc->uuid}/import-local", [
            'file' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('version.version_number', 2);
        $this->assertStringContainsString('Simulasi Dinamika Fluida Komputasi', $response->json('title'));

        // Assert database has updated information
        $refreshed = $initialDoc->fresh();
        $this->assertEquals(2, $refreshed->current_version);
        $this->assertStringContainsString('OpenFOAM', $refreshed->content_html);

        // Assert new version snapshot is recorded
        $v2 = DocumentVersion::where('document_id', $initialDoc->id)->where('version_number', 2)->first();
        $this->assertNotNull($v2);
        $this->assertStringContainsString('simulasi_fluida.html', $v2->change_summary);

        // Assert audit trail
        $audit = AuditEvent::where('document_id', $initialDoc->id)->where('event_type', 'document_imported')->first();
        $this->assertNotNull($audit);
        $this->assertEquals(2, $audit->details['version']);
    }

    /**
     * Black-Box Scenario 3: User imports local file to create new document via API endpoint.
     */
    public function test_black_box_import_new_document_via_api(): void
    {
        $txtContent = "Naskah Monograf Arkeologi Maritim\n\nPenelitian bangkai kapal kuno abad ke-14 di Selat Malaka.";
        $file = UploadedFile::fake()->createWithContent('arkeologi_maritim.txt', $txtContent);

        $response = $this->postJson('/api/documents/server/import-new', [
            'file' => $file,
            'restricted_mode' => 'read_only',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $uuid = $response->json('document.uuid');
        $this->assertNotEmpty($uuid);

        $doc = Document::where('uuid', $uuid)->first();
        $this->assertNotNull($doc);
        $this->assertEquals('read_only', $doc->restricted_mode);
        $this->assertEquals(1, $doc->current_version);
        $this->assertStringContainsString('Selat Malaka', $doc->content_html);
    }

    /**
     * Black-Box Scenario 4: Validation failures - file too large or invalid request.
     */
    public function test_black_box_import_validation_failures(): void
    {
        $doc = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Dokumen Validasi Uji',
            'content_html' => '<p>Konten.</p>',
            'current_version' => 1,
        ]);

        // File too large (>20MB)
        $largeFile = UploadedFile::fake()->create('dokumen_raksasa.docx', 25000); // 25MB

        $responseLarge = $this->postJson("/api/documents/server/{$doc->uuid}/import-local", [
            'file' => $largeFile,
        ]);
        $responseLarge->assertStatus(422);

        // Empty request without file or raw_content
        $responseEmpty = $this->postJson("/api/documents/server/{$doc->uuid}/import-local", []);
        $responseEmpty->assertStatus(422);

        // Non-existent document UUID
        $fakeUuid = (string) Str::uuid();
        $responseNotFound = $this->postJson("/api/documents/server/{$fakeUuid}/import-local", [
            'raw_content' => 'Teks naskah.',
        ]);
        $responseNotFound->assertStatus(404);
    }

    /**
     * Black-Box Scenario 5: UI elements render correctly on Panel and Editor (Xishie Studio).
     */
    public function test_black_box_ui_elements_render_import_features(): void
    {
        // Panel documents page renders "Impor Naskah Lokal" button and create modal with import tab
        $responsePanel = $this->get('/panel/documents');
        $responsePanel->assertStatus(200);
        $responsePanel->assertSee('Impor Naskah Lokal', false);
        $responsePanel->assertSee('tab-mode-import', false);
        $responsePanel->assertSee('create-doc-file-input', false);

        // Editor with newly created document renders new manuscript import banner and Xishie Studio import modal
        $newDoc = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Draf Baru Eksperimen',
            'content_html' => '<p>Draf baru.</p>',
            'current_version' => 1,
        ]);

        $responseEditor = $this->get("/editor?doc={$newDoc->uuid}&new=1");
        $responseEditor->assertStatus(200);
        $responseEditor->assertSee('new-manuscript-import-banner', false);
        $responseEditor->assertSee('Naskah Baru Berhasil Dibuat', false);
        $responseEditor->assertSee('modal-import-manuscript', false);
        $responseEditor->assertSee('modal-new-manuscript', false);
        $responseEditor->assertSee('editor-import-modal-file-input', false);
        $responseEditor->assertSee('open-import-modal', false);
    }

    /**
     * Black-Box Scenario 6: Full Xishie Studio lifecycle - Create new manuscript then import local file into it.
     */
    public function test_black_box_xishie_studio_create_then_import_lifecycle(): void
    {
        // 1. User creates a new manuscript in Xishie Studio
        $createResponse = $this->postJson('/api/documents/server/create', [
            'title' => 'Naskah Proyek Robotika 2026',
            'content_html' => '<p>Draf kosong awal.</p>',
        ]);

        $createResponse->assertStatus(201);
        $docUuid = $createResponse->json('document.uuid');
        $this->assertNotEmpty($docUuid);

        $initialDoc = Document::where('uuid', $docUuid)->first();
        $this->assertNotNull($initialDoc);
        $this->assertEquals(2, $initialDoc->current_version);

        // 2. User imports local file into the newly created manuscript
        $mdText = "# Laporan Navigasi Robotika Otonom\n\nPenelitian ini menguji algoritma SLAM lidar 2D pada lingkungan industri tertutup.";
        $file = UploadedFile::fake()->createWithContent('laporan_slam_robotika.md', $mdText);

        $importResponse = $this->postJson("/api/documents/server/{$docUuid}/import-local", [
            'file' => $file,
        ]);

        $importResponse->assertStatus(200);
        $importResponse->assertJsonPath('success', true);
        $importResponse->assertJsonPath('version.version_number', 3);

        // 3. Verify all information is automatically stored in program database
        $savedDoc = $initialDoc->fresh();
        $this->assertEquals(3, $savedDoc->current_version);
        $this->assertStringContainsString('Navigasi Robotika Otonom', $savedDoc->title);
        $this->assertStringContainsString('SLAM lidar 2D', $savedDoc->content_html);

        $v3 = DocumentVersion::where('document_id', $savedDoc->id)->where('version_number', 3)->first();
        $this->assertNotNull($v3);
        $this->assertStringContainsString('laporan_slam_robotika.md', $v3->change_summary);

        $audit = AuditEvent::where('document_id', $savedDoc->id)->where('event_type', 'document_imported')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertEquals('local_import', $audit->details['source']);
        $this->assertEquals('laporan_slam_robotika.md', $audit->details['original_name']);
    }
}
