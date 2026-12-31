<?php

use App\Models\AiProvider;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('a server snapshot keeps layout, sources, checklist and version notes together', function () {
    $editor = [
        'marginPreset' => 'skripsi', 'columns' => 2, 'orientation' => 'landscape',
        'watermark' => ['text' => 'Draf'], 'sources' => [['id' => 'ref', 'title' => 'Artikel']],
    ];
    $doc = $this->postJson('/api/documents/server/create', [
        'title' => 'Penanda',
        'content_html' => '<p>Utuh</p>',
        'editor' => $editor,
    ])->assertCreated()->json('document');

    $url = '/api/documents/server/'.$doc['uuid'].'/versions';
    $this->postJson($url, [
        'title' => 'Revisi',
        'content_html' => '<p><input type="checkbox" checked> Selesai</p>',
        'summary' => 'Catatan revisi',
        'expected_version' => $doc['current_version'],
        'editor' => $editor,
    ])->assertCreated()->assertJsonPath('version.change_summary', 'Catatan revisi')
        ->assertJsonPath('version.model_json.editor.marginPreset', 'skripsi');

    $this->postJson($url, ['title' => 'Konflik', 'expected_version' => $doc['current_version']])->assertConflict();
    $current = Document::whereUuid($doc['uuid'])->sole();
    expect($current->title)->toBe('Revisi')
        ->and($current->model_json['editor'])->toEqual($editor)
        ->and($current->content_html)->toContain('checked');
    $this->get('/editor?doc='.$doc['uuid'])->assertOk()->assertSee('Selesai')->assertSee('skripsi');
});

test('the editor uses the configured worker and never substitutes a simulated reply for a provider failure', function () {
    Http::preventStrayRequests();
    Http::fake(['https://provider.example/v1/chat/completions' => Http::sequence()
        ->push(['choices' => [['message' => ['content' => 'Sampel berjumlah 71.']]]])
        ->pushStatus(401)]);
    $provider = AiProvider::create([
        'name' => 'Worker', 'provider' => 'openai', 'api_key' => 'fixture',
        'base_url' => 'https://provider.example/v1', 'is_active' => true,
        'models' => ['worker'], 'default_model' => 'worker', 'worker_model' => 'worker',
    ]);
    $payload = ['action' => 'summarize', 'provider' => $provider->uuid, 'selection' => 'Ada 71 responden.', 'context' => 'Studi di Samarinda.'];
    $this->postJson('/api/documents/ai-assistant', $payload)->assertOk()
        ->assertJsonPath('options.0', 'Sampel berjumlah 71.');
    Http::assertSent(fn ($request) => $request['model'] === 'worker'
        && str_contains(collect($request['messages'])->last()['content'], '71 responden')
        && str_contains(collect($request['messages'])->last()['content'], 'Samarinda'));
    $this->postJson('/api/documents/ai-assistant', $payload)->assertStatus(502)->assertJson(['success' => false]);
    $provider->update(['is_active' => false]);
    $this->postJson('/api/documents/ai-assistant', $payload)->assertStatus(422);
});

test('opening the workspace never creates example manuscripts', function () {
    $this->get('/panel/dashboard')->assertOk()
        ->assertSee('Belum ada naskah')
        ->assertSee('Belum ada aktivitas penyuntingan')
        ->assertDontSee('Lanjutkan menulis');
    $this->get('/panel/documents')->assertOk()->assertSee('Belum ada naskah penelitian');
    $this->assertDatabaseCount('documents', 0);
});

test('the dashboard follows the last edit and suppresses references from locked manuscripts', function () {
    $first = Document::create([
        'title' => 'Draf pertama',
        'content_html' => '<p>Uji</p>',
        'model_json' => ['editor' => ['sources' => [['title' => 'Artikel di draf pertama']]]],
    ]);
    Document::create(['title' => 'Draf kedua', 'content_html' => '<p>Baru</p>']);
    $this->travel(1)->minute();
    $first->touch();

    $this->get('/panel/dashboard')->assertOk()
        ->assertSeeInOrder(['Draf pertama', 'Lanjutkan menulis', 'Draf kedua'])
        ->assertSee('Artikel di draf pertama');

    $first->update(['password_hash' => bcrypt('test')]);
    $this->get('/panel/dashboard')->assertOk()->assertDontSee('Artikel di draf pertama');
});
