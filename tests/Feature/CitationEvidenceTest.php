<?php

use App\Models\AiProvider;
use App\Services\CitationSourceReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->provider = AiProvider::create([
        'name' => 'Model uji',
        'provider' => 'ollama',
        'base_url' => 'http://localhost:11434',
        'models' => ['reviewer'],
        'frontier_model' => 'reviewer',
        'is_active' => true,
    ]);
    $this->payload = [
        'provider_uuid' => $this->provider->uuid,
        'claim' => 'Waktu pemrosesan berkurang 25%.',
        'passages' => ['Introduction', 'Processing time decreased by 25% in the study.'],
    ];
});

test('AI Studio returns only verbatim evidence from the indicated passage', function (string $status) {
    Http::fake(['*/api/chat' => Http::response(['message' => ['content' => json_encode([
        'index' => 1, 'status' => $status, 'quote' => 'Processing time decreased by 25% in the study.', 'reason' => 'Periksa konteks.',
    ])]])]);
    $this->postJson(route('documents.citation-evidence'), $this->payload)
        ->assertOk()->assertJsonPath('status', $status)->assertJsonPath('index', 1)
        ->assertJsonPath('quote', $this->payload['passages'][1]);
    Http::assertSent(fn ($request) => $request['model'] === 'reviewer'
        && str_contains($request['messages'][1]['content'], $this->payload['claim']));
})->with(['supported', 'partial', 'contradicted']);

test('invented quotes, incorrect indexes and upstream errors never produce evidence', function (int $index, string $quote) {
    Http::fake(['*/api/chat' => Http::response(['message' => ['content' => json_encode([
        'index' => $index, 'status' => 'supported', 'quote' => $quote,
    ])]])]);
    $this->postJson(route('documents.citation-evidence'), $this->payload)
        ->assertStatus(502)->assertJsonMissingPath('quote');
})->with([[1, 'Processing time decreased by 90%.'], [0, 'Processing time decreased by 25%'], [8, 'Introduction']]);

test('provider failures do not fall back to simulated answers', function () {
    Http::fake(['*/api/chat' => Http::response([], 503)]);
    $this->postJson(route('documents.citation-evidence'), $this->payload)->assertStatus(502);
});

test('missing evidence and inactive providers are distinct outcomes', function () {
    Http::fake(['*/api/chat' => Http::response(['message' => ['content' => '{"status":"not_found"}']])]);
    $this->postJson(route('documents.citation-evidence'), $this->payload)
        ->assertOk()->assertJsonPath('status', 'not_found')->assertJsonMissingPath('quote');
    $this->provider->update(['is_active' => false]);
    $this->postJson(route('documents.citation-evidence'), $this->payload)->assertUnprocessable();
    Http::assertSentCount(1);
});

test('article text keeps original section and paragraph numbers', function () {
    $passages = app(CitationSourceReader::class)->paragraphs(
        '<nav><p>Home</p></nav><article><h2>Hasil</h2><p>Data A</p><p>Rata-rata naik 25%.</p></article>'
    );
    expect($passages[1])->toBe(['text' => 'Rata-rata naik 25%.', 'section' => 'Hasil', 'paragraph' => 2]);
});

test('citation source reader rejects local URLs', function () {
    $this->postJson(route('documents.citation-source'), ['url' => 'http://127.0.0.1/paper'])->assertUnprocessable();
});

test('saving citation evidence updates the same manuscript and rejects stale versions', function () {
    $doc = $this->postJson(route('documents.server.create'), ['title' => 'Awal'])->assertCreated()->json('document');
    $html = '<p><span class="citation-passage" data-quote="Original sentence.">Klaim.</span></p>';
    $payload = [
        'title' => 'Revisi', 'content_html' => $html, 'expected_version' => $doc['current_version'], 'summary' => 'Bukti baru',
    ];
    $endpoint = route('documents.server.versions.create', $doc['uuid']);
    $this->postJson($endpoint, $payload)->assertCreated()->assertJsonPath('version.change_summary', 'Bukti baru');
    $this->postJson($endpoint, $payload)->assertConflict();
    $this->getJson(route('documents.server.show', $doc['uuid']))->assertJsonPath('document.title', 'Revisi')
        ->assertJsonPath('document.content_html', $html);
    $this->assertDatabaseCount('documents', 1);
});
