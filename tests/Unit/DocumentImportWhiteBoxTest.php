<?php

namespace Tests\Unit;

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\PanelController;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentImportWhiteBoxTest extends TestCase
{
    /**
     * White-Box: Test PanelController::storeDocument creates a document, initial version,
     * and audit event from an uploaded local Markdown file.
     */
    public function test_white_box_panel_store_document_from_uploaded_local_file(): void
    {
        $panelController = app(PanelController::class);

        $markdownContent = "# Analisis Jaringan Sensor Nirkabel\n\nPenelitian ini mengevaluasi protokol routing hemat energi.\n\n## Metodologi\n\nSimulasi dilakukan menggunakan NS-3.";
        $file = UploadedFile::fake()->createWithContent('jaringan_sensor.md', $markdownContent);

        $request = Request::create('/panel/documents', 'POST', [
            'restricted_mode' => 'none',
        ], [], [
            'file' => $file,
        ]);

        $response = $panelController->storeDocument($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);

        // Verify Document persisted in program database
        $document = Document::where('title', 'like', '%Analisis Jaringan Sensor Nirkabel%')->latest()->first();
        $this->assertNotNull($document, 'Dokumen harus tersimpan otomatis di database sistem.');
        $this->assertStringContainsString('Analisis Jaringan Sensor Nirkabel', $document->title);
        $this->assertStringContainsString('NS-3', $document->content_html);
        $this->assertEquals(1, $document->current_version);
        $this->assertNotEmpty($document->model_json);

        // Verify DocumentVersion snapshot persisted in program database
        $version = DocumentVersion::where('document_id', $document->id)->first();
        $this->assertNotNull($version, 'Snapshot versi pertama harus otomatis tersimpan di program.');
        $this->assertEquals(1, $version->version_number);
        $this->assertStringContainsString('jaringan_sensor.md', $version->change_summary);
        $this->assertEquals('Dr. Peneliti (Penulis Utama)', $version->author);

        // Verify AuditEvent persisted in program database
        $audit = AuditEvent::where('document_id', $document->id)->first();
        $this->assertNotNull($audit, 'Log audit harus otomatis tercatat di sistem.');
        $this->assertEquals('document_imported', $audit->event_type);
        $this->assertEquals('local_import', $audit->details['source']);
        $this->assertEquals('jaringan_sensor.md', $audit->details['original_name']);
    }

    /**
     * White-Box: Test PanelController::storeDocument via JSON request returns 200 with document and redirect_url.
     */
    public function test_white_box_panel_store_document_via_json_with_custom_title(): void
    {
        $panelController = app(PanelController::class);

        $htmlContent = '<h1>Sistem Cerdas Pertanian Presisi</h1><p>Pemantauan kelembapan tanah berbasis IoT.</p>';
        $file = UploadedFile::fake()->createWithContent('pertanian.html', $htmlContent);

        $customTitle = 'IoT Pertanian Presisi Modern 2026';

        $request = Request::create('/panel/documents', 'POST', [
            'title' => $customTitle,
            'restricted_mode' => 'read_only',
        ], [], [
            'file' => $file,
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $panelController->storeDocument($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);

        $this->assertTrue($data['success']);
        $this->assertEquals($customTitle, $data['document']['title']);
        $this->assertEquals('read_only', $data['document']['restricted_mode']);
        $this->assertStringContainsString('/editor?doc=', $data['redirect_url']);

        $persisted = Document::where('uuid', $data['document']['uuid'])->first();
        $this->assertNotNull($persisted);
        $this->assertEquals($customTitle, $persisted->title);
    }

    /**
     * White-Box: Test DocumentController::importLocalToDocument updates existing document,
     * creates new version snapshot (incremented), and logs audit event.
     */
    public function test_white_box_import_local_to_existing_document(): void
    {
        $documentController = app(DocumentController::class);

        $initialDoc = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Naskah Awal Kosong',
            'content_html' => '<p>Draf awal.</p>',
            'current_version' => 1,
        ]);

        DocumentVersion::create([
            'document_id' => $initialDoc->id,
            'version_number' => 1,
            'title' => $initialDoc->title,
            'content_html' => $initialDoc->content_html,
            'author' => 'Dr. Peneliti',
            'change_summary' => 'Inisiasi draf',
        ]);

        $importedMd = "# Implementasi Kriptografi Post-Quantum\n\nAlgoritma berbasis kisi (lattice-based cryptography) diuji pada server web.";
        $file = UploadedFile::fake()->createWithContent('kriptografi_post_quantum.md', $importedMd);

        $request = Request::create("/api/documents/server/{$initialDoc->uuid}/import-local", 'POST', [], [], [
            'file' => $file,
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $documentController->importLocalToDocument($request, $initialDoc->uuid);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);

        $this->assertTrue($data['success']);
        $this->assertStringContainsString('Kriptografi Post-Quantum', $data['title']);
        $this->assertEquals(2, $data['version']['version_number']);

        // Verify Document updated in program database
        $refreshed = $initialDoc->fresh();
        $this->assertEquals(2, $refreshed->current_version);
        $this->assertStringContainsString('lattice-based', $refreshed->content_html);

        // Verify version 2 exists
        $v2 = DocumentVersion::where('document_id', $initialDoc->id)->where('version_number', 2)->first();
        $this->assertNotNull($v2);
        $this->assertStringContainsString('kriptografi_post_quantum.md', $v2->change_summary);

        // Verify audit event
        $audit = AuditEvent::where('document_id', $initialDoc->id)->where('event_type', 'document_imported')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('local_import', $audit->details['source']);
        $this->assertEquals('kriptografi_post_quantum.md', $audit->details['original_name']);
        $this->assertEquals(2, $audit->details['version']);
    }

    /**
     * White-Box: Test DocumentController::importNewDocument creates a new manuscript directly from local file.
     */
    public function test_white_box_import_new_document_directly(): void
    {
        $documentController = app(DocumentController::class);

        $txtContent = "Judul Riset Bioteknologi Terapan\n\nPenelitian ini berfokus pada isolasi enzim termofilik dari sumber air panas.";
        $file = UploadedFile::fake()->createWithContent('enzim_termofilik.txt', $txtContent);

        $request = Request::create('/api/documents/server/import-new', 'POST', [
            'restricted_mode' => 'comments_only',
        ], [], [
            'file' => $file,
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $documentController->importNewDocument($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(201, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['document']['uuid']);
        $this->assertEquals(1, $data['version']['version_number']);
        $this->assertStringContainsString('/editor?doc=', $data['redirect_url']);

        $docInDb = Document::where('uuid', $data['document']['uuid'])->first();
        $this->assertNotNull($docInDb);
        $this->assertEquals('comments_only', $docInDb->restricted_mode);
        $this->assertStringContainsString('enzim termofilik', $docInDb->content_html);
    }

    /**
     * White-Box: Test DocumentController::import dispatches correctly based on doc_uuid and save_to_program.
     */
    public function test_white_box_import_dispatch_options(): void
    {
        $documentController = app(DocumentController::class);

        $existing = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Draf Awal untuk Dispatch',
            'content_html' => '<p>Konten awal.</p>',
            'current_version' => 1,
        ]);

        $file = UploadedFile::fake()->createWithContent('naskah_uji.txt', "Paragraf riset terbaru.\n\nParagraf kedua.");

        // Dispatch with doc_uuid
        $reqExisting = Request::create('/api/documents/import', 'POST', [
            'doc_uuid' => $existing->uuid,
        ], [], [
            'file' => $file,
        ]);
        $respExisting = $documentController->import($reqExisting);
        $this->assertTrue($respExisting->getData(true)['success']);
        $this->assertEquals(2, $existing->fresh()->current_version);

        // Dispatch with save_to_program flag
        $file2 = UploadedFile::fake()->createWithContent('naskah_baru_flag.txt', 'Teks baru mandiri.');
        $reqNew = Request::create('/api/documents/import', 'POST', [
            'save_to_program' => '1',
        ], [], [
            'file' => $file2,
        ]);
        $respNew = $documentController->import($reqNew);
        $this->assertEquals(201, $respNew->getStatusCode());
        $this->assertTrue($respNew->getData(true)['success']);
    }
}
