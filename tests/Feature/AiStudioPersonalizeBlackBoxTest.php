<?php

use App\Models\AiProvider;
use App\Services\AiStudioService;

/*
|--------------------------------------------------------------------------
| Black Box Feature Tests: AI Provider Personalize & Transparency
|--------------------------------------------------------------------------
| Testing user-facing page, searchable provider select, registered models,
| Frontier vs Worker job allocations, transparency matrix, and save logic.
*/

test('black-box: ai provider personalize page loads successfully at /panel/ai-studio/personalize', function () {
    $response = $this->get('/panel/ai-studio/personalize');

    $response->assertStatus(200);
    $response->assertSee('Personalisasi & Transparansi Model AI');
    $response->assertSee('Frontier Model');
    $response->assertSee('Worker Model');
});

test('black-box: ai provider personalize page renders searchable provider select with search input', function () {
    $response = $this->get('/panel/ai-studio/personalize');

    $response->assertStatus(200);
    $response->assertSee('Langkah 1: Pilih AI Provider');
    $response->assertSee('personalize-provider-select', false);
    $response->assertSee('personalize-provider-search-trigger', false);
    $response->assertSee('personalize-provider-search-input', false);
    $response->assertSee('personalize-provider-options-list', false);
    $response->assertSee('personalize-provider-dropdown', false);
    $response->assertSee('personalize-provider-empty-result', false);
    $response->assertSee('personalize-provider-chevron', false);
});

test('black-box: ai provider personalize page displays registered models and both job selectors', function () {
    $provider = AiProvider::active()->first();
    expect($provider)->not->toBeNull();

    $response = $this->get('/panel/ai-studio/personalize?provider='.$provider->uuid);

    $response->assertStatus(200);
    $response->assertSee('Model yang Terdaftar pada '.$provider->name);
    $response->assertSee('frontier-model-select', false);
    $response->assertSee('frontier-model-search-trigger', false);
    $response->assertSee('frontier-model-search-input', false);
    $response->assertSee('frontier-model-dropdown', false);
    $response->assertSee('frontier-model-options-list', false);
    $response->assertSee('frontier-model-empty-result', false);
    $response->assertSee('worker-model-select', false);
    $response->assertSee('worker-model-search-trigger', false);
    $response->assertSee('worker-model-search-input', false);
    $response->assertSee('worker-model-dropdown', false);
    $response->assertSee('worker-model-options-list', false);
    $response->assertSee('worker-model-empty-result', false);
    $response->assertSee('btn-save-personalize', false);
    $response->assertSee('Matriks Transparansi Alokasi Komputasi');
    $response->assertSee('Uji Coba Alokasi Permintaan Otomatis');
});

test('black-box: user can save personalized frontier and worker model allocations via form', function () {
    $provider = AiProvider::create([
        'name' => 'Custom Allocation Provider '.uniqid(),
        'provider' => 'openai',
        'models' => ['gpt-4o', 'gpt-4o-mini', 'o1-preview'],
        'default_model' => 'gpt-4o',
        'frontier_model' => 'gpt-4o',
        'worker_model' => 'gpt-4o-mini',
        'is_active' => true,
    ]);

    $response = $this->post('/panel/ai-studio/personalize', [
        'provider_uuid' => $provider->uuid,
        'frontier_model' => 'o1-preview',
        'worker_model' => 'gpt-4o-mini',
    ]);

    $response->assertRedirect('/panel/ai-studio/personalize?provider='.$provider->uuid);
    $response->assertSessionHas('success');

    $provider->refresh();
    expect($provider->frontier_model)->toBe('o1-preview')
        ->and($provider->worker_model)->toBe('gpt-4o-mini');
});

test('black-box: save personalize supports json requests and returns updated model roles', function () {
    $provider = AiProvider::create([
        'name' => 'JSON Personalize Provider '.uniqid(),
        'provider' => 'gemini',
        'models' => ['gemini-2.0-flash', 'gemini-1.5-pro'],
        'default_model' => 'gemini-2.0-flash',
        'frontier_model' => 'gemini-2.0-flash',
        'worker_model' => 'gemini-2.0-flash',
        'is_active' => true,
    ]);

    $response = $this->postJson('/panel/ai-studio/personalize', [
        'provider_uuid' => $provider->uuid,
        'frontier_model' => 'gemini-1.5-pro',
        'worker_model' => 'gemini-2.0-flash',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'provider' => [
                'uuid' => $provider->uuid,
                'frontier_model' => 'gemini-1.5-pro',
                'worker_model' => 'gemini-2.0-flash',
            ],
        ]);
});

test('black-box: save personalize validates required inputs with 422', function () {
    $response = $this->postJson('/panel/ai-studio/personalize', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['provider_uuid', 'frontier_model', 'worker_model']);
});

test('black-box: api provider models endpoint returns json with models and active roles', function () {
    $provider = AiProvider::active()->first();
    expect($provider)->not->toBeNull();

    $response = $this->getJson('/panel/ai-studio/providers/'.$provider->uuid.'/models');

    $response->assertOk()
        ->assertJsonStructure([
            'success',
            'uuid',
            'name',
            'provider_label',
            'badge_color',
            'models',
            'default_model',
            'frontier_model',
            'worker_model',
        ]);
});

test('black-box: panel sidebar contains Personalisasi Model navigation link', function () {
    $response = $this->get('/panel/dashboard');

    $response->assertStatus(200);
    $response->assertSee(route('panel.ai-studio.personalize'), false);
    $response->assertSee('Personalisasi Model');
    $response->assertSee('Roles');
});

test('black-box: transparency matrix renders all five workflow rows with allocation characteristics and transparency reasons', function () {
    $provider = AiProvider::active()->first();
    expect($provider)->not->toBeNull();

    $response = $this->get('/panel/ai-studio/personalize?provider='.$provider->uuid);

    $response->assertStatus(200);

    // Row 1: Brainstorming
    $response->assertSee('Brainstorming Ide &amp; Kerangka Bab', false);
    $response->assertSee('Penalaran Tinggi, Konteks Luas');
    $response->assertSee('Menghindari halusinasi pada perumusan metodologi');

    // Row 2: Elaborasi
    $response->assertSee('Elaborasi Argumen &amp; Pembahasan', false);
    $response->assertSee('Sintesis Kritis, Koherensi Bab');
    $response->assertSee('Memerlukan penalaran logika akademik antar bab');

    // Row 3: Koreksi PUEBI
    $response->assertSee('Koreksi Ejaan &amp; PUEBI / Gramatika', false);
    $response->assertSee('Latensi Instan (&lt; 1s), Presisi Aturan', false);
    $response->assertSee('Tugas leksikal deterministik hemat komputasi');

    // Row 4: Format Sitasi
    $response->assertSee('Format Sitasi &amp; Daftar Pustaka', false);
    $response->assertSee('Format String &amp; Regex Templating', false);
    $response->assertSee('Penataan APA/IEEE tidak membutuhkan parameter besar');

    // Row 5: Ringkasan Eksekutif
    $response->assertSee('Ringkasan Eksekutif &amp; Parafrase Cepat', false);
    $response->assertSee('Throughput Tinggi, Biaya Rendah');
    $response->assertSee('Memberikan respons cepat saat pengguna mengedit teks');
});

test('black-box: personalize page renders prompt blueprint elements and system prompt inputs', function () {
    $provider = AiProvider::active()->first();
    expect($provider)->not->toBeNull();

    $response = $this->get('/panel/ai-studio/personalize?provider='.$provider->uuid);

    $response->assertStatus(200);
    $response->assertSee('frontier-system-prompt-input', false);
    $response->assertSee('worker-system-prompt-input', false);
    $response->assertSee('btn-inspect-prompt-brainstorming', false);
    $response->assertSee('matrix-prompt-detail-brainstorming', false);
    $response->assertSee('btn-inspect-prompt-grammar', false);
    $response->assertSee('matrix-prompt-detail-grammar', false);
    $response->assertSee('Arsitektur &amp; Prinsip Rekayasa Prompt Personalisasi', false);
    $response->assertSee('Scientific Chain-of-Thought');
    $response->assertSee('Zero-Overhead Response');
});

test('black-box: user can persist custom system prompts for frontier and worker models', function () {
    $provider = AiProvider::create([
        'name' => 'Custom Prompt Provider '.uniqid(),
        'provider' => 'gemini',
        'models' => ['gemini-2.0-flash', 'gemini-1.5-pro'],
        'default_model' => 'gemini-2.0-flash',
        'frontier_model' => 'gemini-1.5-pro',
        'worker_model' => 'gemini-2.0-flash',
        'is_active' => true,
    ]);

    $response = $this->post('/panel/ai-studio/personalize', [
        'provider_uuid' => $provider->uuid,
        'frontier_model' => 'gemini-1.5-pro',
        'worker_model' => 'gemini-2.0-flash',
        'frontier_system_prompt' => 'Instruksi Khusus Frontier: Analisis mendalam metodologi Scopus Q1.',
        'worker_system_prompt' => 'Instruksi Khusus Worker: Format PUEBI super cepat tanpa basa-basi.',
    ]);

    $response->assertRedirect('/panel/ai-studio/personalize?provider='.$provider->uuid);
    $response->assertSessionHas('success');

    $provider->refresh();
    expect($provider->frontier_system_prompt)->toBe('Instruksi Khusus Frontier: Analisis mendalam metodologi Scopus Q1.')
        ->and($provider->worker_system_prompt)->toBe('Instruksi Khusus Worker: Format PUEBI super cepat tanpa basa-basi.');
});

test('black-box: personalize page renders editable blueprint textareas, save, reset, and test controls for all flows', function () {
    $provider = AiProvider::active()->first();
    expect($provider)->not->toBeNull();

    $response = $this->get('/panel/ai-studio/personalize?provider='.$provider->uuid);

    $response->assertStatus(200);

    $flows = ['brainstorming', 'elaborate', 'grammar', 'citation', 'summarize'];
    foreach ($flows as $flow) {
        $response->assertSee('textarea-blueprint-'.$flow, false);
        $response->assertSee('btn-save-blueprint-'.$flow, false);
        $response->assertSee('btn-reset-blueprint-'.$flow, false);
        $response->assertSee('test-input-'.$flow, false);
        $response->assertSee('btn-run-test-'.$flow, false);
        $response->assertSee('test-result-wrapper-'.$flow, false);
        $response->assertSee('test-output-formatted-'.$flow, false);
    }
});

test('black-box: user can save customized blueprint prompt via POST endpoint', function () {
    $provider = AiProvider::create([
        'name' => 'Blueprint Save Provider '.uniqid(),
        'provider' => 'openai',
        'models' => ['gpt-4o', 'gpt-4o-mini'],
        'default_model' => 'gpt-4o',
        'is_active' => true,
    ]);

    $customBlueprint = 'Rancang argumen ilmiah berbasis teori empiris: {{topic}}';

    $response = $this->postJson('/panel/ai-studio/personalize/blueprint/save', [
        'provider_uuid' => $provider->uuid,
        'flow_id' => 'brainstorming',
        'prompt_blueprint' => $customBlueprint,
        'action' => 'save',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'is_customized' => true,
            'prompt_blueprint' => $customBlueprint,
        ]);

    $provider->refresh();
    expect($provider->getBlueprintPrompt('brainstorming'))->toBe($customBlueprint);
});

test('black-box: user can reset customized blueprint prompt back to default via POST endpoint', function () {
    $provider = AiProvider::create([
        'name' => 'Blueprint Reset Provider '.uniqid(),
        'provider' => 'openai',
        'models' => ['gpt-4o', 'gpt-4o-mini'],
        'default_model' => 'gpt-4o',
        'blueprint_prompts' => [
            'grammar' => 'Custom grammar prompt {{text}}',
        ],
        'is_active' => true,
    ]);

    $response = $this->postJson('/panel/ai-studio/personalize/blueprint/save', [
        'provider_uuid' => $provider->uuid,
        'flow_id' => 'grammar',
        'action' => 'reset',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'is_customized' => false,
        ]);

    $provider->refresh();
    expect($provider->getBlueprintPrompt('grammar'))->toBeNull();
});

test('black-box: blueprint save endpoint validates flow_id and provider_uuid with 422', function () {
    $response = $this->postJson('/panel/ai-studio/personalize/blueprint/save', [
        'provider_uuid' => 'invalid-uuid-format',
        'flow_id' => 'invalid-flow-name',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['provider_uuid', 'flow_id']);
});

test('black-box: live testing blueprint prompt adapts to role and executes model call', function () {
    $provider = AiProvider::create([
        'name' => 'Live Test Provider '.uniqid(),
        'provider' => 'openai',
        'models' => ['gpt-4o-front', 'gpt-4o-mini-work'],
        'default_model' => 'gpt-4o-front',
        'frontier_model' => 'gpt-4o-front',
        'worker_model' => 'gpt-4o-mini-work',
        'is_active' => true,
    ]);

    // Mock AiStudioService to avoid external API calls during black-box test
    $mockService = Mockery::mock(AiStudioService::class);
    $mockService->shouldReceive('chat')
        ->once()
        ->withArgs(function ($prov, $model, $messages = null, $systemPrompt = null) {
            return $model === 'gpt-4o-front';
        })
        ->andReturn([
            'content' => "### Hasil Hipotesis\n- Hipotesis utama terkonfirmasi.",
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 15, 'total_tokens' => 45],
            'model' => 'gpt-4o-front',
        ]);

    app()->instance(AiStudioService::class, $mockService);

    $response = $this->postJson('/panel/ai-studio/personalize/blueprint/test', [
        'provider_uuid' => $provider->uuid,
        'flow_id' => 'brainstorming',
        'input_payload' => 'Uji Hipotesis Metode Kualitatif',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'role' => 'Frontier Model',
            'model_used' => 'gpt-4o-front',
        ])
        ->assertJsonStructure([
            'content',
            'formatted_content',
            'latency_ms',
            'usage',
        ]);

    expect($response->json('formatted_content'))->toContain('Hasil Hipotesis');
});

test('black-box: live testing blueprint prompt validates input with 422', function () {
    $response = $this->postJson('/panel/ai-studio/personalize/blueprint/test', [
        'provider_uuid' => 'non-existent-uuid',
        'flow_id' => 'unknown-flow',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['provider_uuid', 'flow_id']);
});
