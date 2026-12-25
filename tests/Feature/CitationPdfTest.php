<?php

use App\Models\Document;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->uploadPaper = fn (string $body) => $this->call(
        'PUT', route('documents.citation-pdfs.store'), [], [], [],
        ['CONTENT_TYPE' => 'application/pdf', 'HTTP_ACCEPT' => 'application/json'], $body,
    );
});

test('a PDF is stored once and a new session needs the referencing manuscript', function () {
    $file = "%PDF-1.7\n".str_repeat('a', 3 * 1024 * 1024)."\n%%EOF";
    $id = ($this->uploadPaper)($file)->assertCreated()->json('id');
    ($this->uploadPaper)($file)->assertOk()->assertJsonPath('id', $id);
    expect(Storage::disk('local')->allFiles('citation-pdfs'))->toHaveCount(1);

    $url = route('documents.citation-pdfs.show', substr($id, 7));
    $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->flushSession();
    $this->getJson($url)->assertNotFound();
    $doc = Document::create(['title' => 'Uji', 'content_html' => '<p>Tanpa lampiran</p>']);
    $url .= '?doc='.$doc->uuid;
    $this->getJson($url)->assertNotFound();
    $doc->update(['content_html' => '<span class="citation-passage" data-pdf-id="'.$id.'">Klaim</span>']);
    $download = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($download->streamedContent())->toBe($file);
});

test('a renamed file, a truncated PDF and a file above 20 MB are rejected', function () {
    ($this->uploadPaper)('<script>alert(1)</script>')->assertUnprocessable();
    ($this->uploadPaper)('%PDF-1.4')->assertUnprocessable();
    ($this->uploadPaper)('%PDF-1.4'.str_repeat(' ', 20 * 1024 * 1024).'%%EOF')->assertStatus(413);
    expect(Storage::disk('local')->allFiles('citation-pdfs'))->toBeEmpty();
});
