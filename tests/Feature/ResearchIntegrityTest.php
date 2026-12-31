<?php

use App\Models\AiProvider;
use App\Services\AiStudioService;
use App\Services\AiUsageMode;
use Illuminate\Support\Facades\Http;

test('AI restrictions cover the editor, chat and evidence APIs before any request is sent', function (string $mode) {
    Http::fake();
    $provider = AiProvider::create([
        'name' => 'External', 'provider' => 'openai', 'api_key' => 'sk-example',
        'base_url' => 'https://example.org', 'models' => ['test'], 'is_active' => true,
    ]);
    $this->post('/panel/ai-studio/mode', ['mode' => $mode])->assertCookie('ai_usage', $mode);
    $this->withCredentials()->withCookie('ai_usage', $mode);
    $this->getJson('/api/documents/ai-providers')->assertOk()->assertJsonMissing(['uuid' => $provider->uuid]);
    $data = ['provider_uuid' => $provider->uuid];
    $this->postJson('/api/documents/ai-assistant', $data + ['action' => 'rewrite', 'selection' => 'Riset'])->assertForbidden();
    $this->postJson('/api/documents/ai-assistant', ['action' => 'rewrite'])->assertForbidden();
    $this->postJson('/panel/ai-studio/chat/send', $data + ['message' => 'Riset', 'model' => 'test'])->assertForbidden();
    $this->postJson('/api/documents/citation-evidence', $data + ['claim' => 'Riset', 'passages' => ['Riset']])->assertForbidden();
    $this->assertDatabaseCount('ai_chat_messages', 0);
    Http::assertNothingSent();
})->with(['local', 'off']);

test('a local rewrite keeps the protected markers in the provider request', function () {
    Http::fake(['http://127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => 'Naik [[SP1]].']])]);
    $provider = AiProvider::create([
        'name' => 'Lokal', 'provider' => 'ollama', 'base_url' => 'http://localhost:11434',
        'models' => ['lokal'], 'default_model' => 'lokal', 'is_active' => true,
    ]);
    $this->withCredentials()->withCookie('ai_usage', 'local')
        ->postJson('/api/documents/ai-assistant', [
            'provider_uuid' => $provider->uuid, 'action' => 'rewrite', 'selection' => 'Meningkat [[SP1]].',
        ])->assertOk()->assertJsonPath('options.0', 'Naik [[SP1]].');
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['model'] === 'lokal'
        && str_contains($request['messages'][1]['content'], 'Meningkat [[SP1]].'));
});

test('private mode routes locally and declines redirected and cloud model requests', function () {
    request()->cookies->set('ai_usage', 'local');
    $provider = new AiProvider(['provider' => 'ollama', 'base_url' => 'http://localhost:11434']);
    $service = app(AiStudioService::class);
    foreach (['https://example.com', 'http://localhost@outside.test', 'http://localhost:11434/redirect', 'http://127.0.0.1.example.org'] as $url) {
        expect(AiUsageMode::allows('ollama', $url))->toBeFalse();
    }
    expect(AiUsageMode::allows('custom', 'http://localhost:11434'))->toBeFalse();
    expect(fn () => AiUsageMode::check($provider, 'model:cloud'))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
    Http::fake(['http://127.0.0.1:11434/api/chat' => Http::response(null, 307, ['Location' => 'https://example.org'])]);
    $service->executeLiveChat($provider, 'local', [['role' => 'user', 'content' => 'Teks']], null);
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:11434/api/chat');
});

test('academic DOCX contains two numbered sections and a page field without duplicate page breaks', function () {
    $response = $this->post('/api/documents/export', [
        'title' => 'Uji', 'format' => 'docx', 'page_number_format' => 'academic',
        'content' => '<h1>ABSTRAK</h1><p>Ringkasan.</p><div class="page-break"></div><section><h2>BAB I PENDAHULUAN</h2><div>Isi <span class="citation-passage"><span class="citation-claim">klaim</span> <span class="citation-mark">(Dewi, 2025)</span></span>.</div></section>',
    ])->assertOk();
    $path = tempnam(sys_get_temp_dir(), 'docx-test-');
    try {
        file_put_contents($path, $response->getContent());
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        $xml = $zip->getFromName('word/document.xml');
        $footer = $zip->getFromName('word/footer1.xml');
        $zip->close();
        $dom = new DOMDocument;
        expect($dom->loadXML($xml))->toBeTrue();
        expect($xml)->toContain('w:fmt="lowerRoman" w:start="1"')->toContain('w:fmt="decimal" w:start="1"')
            ->not->toContain('w:br w:type="page"');
        expect(substr_count($xml, '<w:sectPr>'))->toBe(2);
        expect(strpos($xml, 'lowerRoman'))->toBeLessThan(strpos($xml, 'BAB I'));
        expect($dom->textContent)->toContain('Isi klaim (Dewi, 2025).');
        expect($footer)->toContain('w:instr="PAGE"');
    } finally {
        unlink($path);
    }
});
