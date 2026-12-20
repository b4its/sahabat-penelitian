<?php

namespace Tests\Unit;

use App\Http\Controllers\AiStudioController;
use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiProvider;
use App\Services\AiStudioService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiStudioWhiteBoxTest extends TestCase
{
    protected AiStudioService $aiStudioService;

    protected AiStudioController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aiStudioService = new AiStudioService;
        $this->controller = new AiStudioController($this->aiStudioService);
    }

    /**
     * White-box WB01: AiProvider automatically generates UUID upon creation.
     */
    public function test_white_box_ai_provider_auto_generates_uuid(): void
    {
        $provider = AiProvider::create([
            'name' => 'Test Provider '.uniqid(),
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-test-sample-key',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
        ]);

        $this->assertNotEmpty($provider->uuid);
        $this->assertTrue(Str::isUuid($provider->uuid));
    }

    /**
     * White-box WB02: AiProvider encrypts API key and hides it in array/JSON serialization.
     */
    public function test_white_box_ai_provider_encrypts_and_hides_api_key(): void
    {
        $secretKey = 'sk-secret-confidential-key-12345';
        $provider = AiProvider::create([
            'name' => 'Secure Provider',
            'provider' => 'anthropic',
            'api_key' => $secretKey,
            'models' => ['claude-3-5-sonnet-20241022'],
        ]);

        // Key is decryptable via attribute getter
        $this->assertEquals($secretKey, $provider->api_key);

        // Raw database column is encrypted, not plain text
        $rawInDb = \DB::table('ai_providers')->where('id', $provider->id)->value('api_key');
        $this->assertNotEquals($secretKey, $rawInDb);

        // Key is hidden from serialization
        $serialized = $provider->toArray();
        $this->assertArrayNotHasKey('api_key', $serialized);
    }

    /**
     * White-box WB03: Masked API key accessor handles null, short, and long keys correctly.
     */
    public function test_white_box_masked_api_key_accessor(): void
    {
        $localProvider = new AiProvider([
            'provider' => 'ollama',
            'api_key' => null,
        ]);
        $this->assertEquals('(Tanpa API Key / Lokal)', $localProvider->masked_api_key);

        $shortKeyProvider = new AiProvider([
            'provider' => 'custom',
            'api_key' => '12345',
        ]);
        $this->assertEquals('•••••', $shortKeyProvider->masked_api_key);

        $standardKeyProvider = new AiProvider([
            'provider' => 'openai',
            'api_key' => 'sk-proj-1234567890abcdef',
        ]);
        $masked = $standardKeyProvider->masked_api_key;
        $this->assertStringStartsWith('sk-p', $masked);
        $this->assertStringEndsWith('cdef', $masked);
        $this->assertStringContainsString('••••••••', $masked);
    }

    /**
     * White-box WB04: Provider label and badge color return accurate styles for all drivers.
     */
    public function test_white_box_provider_label_and_badge_colors(): void
    {
        $drivers = [
            'openai' => ['OpenAI', 'emerald'],
            'gemini' => ['Google Gemini', 'blue'],
            'anthropic' => ['Anthropic Claude', 'amber'],
            'groq' => ['Groq Cloud', 'orange'],
            'openrouter' => ['OpenRouter', 'purple'],
            'ollama' => ['Ollama (Local)', 'slate'],
            'custom' => ['Custom OpenAI-Compatible', 'cyan'],
        ];

        foreach ($drivers as $driver => [$expectedLabel, $expectedColorKeyword]) {
            $provider = new AiProvider(['provider' => $driver]);
            $this->assertEquals($expectedLabel, $provider->provider_label);
            $this->assertStringContainsString($expectedColorKeyword, $provider->badge_color);
        }
    }

    /**
     * White-box WB05: Active scope filters active vs inactive providers.
     */
    public function test_white_box_scope_active_filters_correctly(): void
    {
        AiProvider::query()->delete();

        $active = AiProvider::create([
            'name' => 'Active Provider',
            'provider' => 'openai',
            'models' => ['gpt-4o'],
            'is_active' => true,
        ]);

        $inactive = AiProvider::create([
            'name' => 'Inactive Provider',
            'provider' => 'gemini',
            'models' => ['gemini-2.0-flash'],
            'is_active' => false,
        ]);

        $activeList = AiProvider::active()->get();
        $this->assertTrue($activeList->contains('id', $active->id));
        $this->assertFalse($activeList->contains('id', $inactive->id));
    }

    /**
     * White-box WB06: Relationships between AiProvider, AiChatSession, and AiChatMessage.
     */
    public function test_white_box_ai_studio_model_relationships(): void
    {
        $provider = AiProvider::create([
            'name' => 'Relationship Provider',
            'provider' => 'openai',
            'models' => ['gpt-4o'],
            'is_active' => true,
        ]);

        $session = AiChatSession::create([
            'title' => 'Sesi Uji Relasi',
            'ai_provider_id' => $provider->id,
            'model' => 'gpt-4o',
        ]);

        $this->assertTrue(Str::isUuid($session->uuid));
        $this->assertEquals($provider->id, $session->provider->id);

        $userMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'Halo AI!',
            'model_used' => 'gpt-4o',
        ]);

        $assistantMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Halo! Ada yang bisa dibantu?',
            'model_used' => 'gpt-4o',
        ]);

        $messages = $session->messages;
        $this->assertCount(2, $messages);
        $this->assertEquals('user', $messages->first()->role);
        $this->assertEquals('assistant', $messages->last()->role);
        $this->assertEquals($session->id, $userMsg->session->id);
    }

    /**
     * White-box WB07: AiStudioService::getProviderPresets provides valid configurations for all drivers.
     */
    public function test_white_box_service_get_provider_presets(): void
    {
        $presets = $this->aiStudioService->getProviderPresets();

        $this->assertArrayHasKey('openai', $presets);
        $this->assertArrayHasKey('gemini', $presets);
        $this->assertArrayHasKey('anthropic', $presets);
        $this->assertArrayHasKey('groq', $presets);
        $this->assertArrayHasKey('ollama', $presets);

        $this->assertNotEmpty($presets['openai']['default_models']);
        $this->assertContains('gpt-4o', $presets['openai']['default_models']);
        $this->assertFalse($presets['ollama']['requires_api_key']);
        $this->assertTrue($presets['gemini']['requires_api_key']);
    }

    /**
     * White-box WB08: ensureDefaultProvidersExist populates default providers idempotently.
     */
    public function test_white_box_service_ensure_default_providers_exist(): void
    {
        AiProvider::query()->delete();
        $this->assertEquals(0, AiProvider::count());

        $this->aiStudioService->ensureDefaultProvidersExist();
        $countAfterFirst = AiProvider::count();
        $this->assertGreaterThanOrEqual(3, $countAfterFirst);

        // Calling again does not duplicate records
        $this->aiStudioService->ensureDefaultProvidersExist();
        $this->assertEquals($countAfterFirst, AiProvider::count());
    }

    /**
     * White-box WB09: testConnection handles demo/test keys and returns success latency.
     */
    public function test_white_box_service_test_connection_demo_mode(): void
    {
        Http::fake();

        $provider = AiProvider::create([
            'name' => 'Demo Provider',
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-test-demo-key-123',
            'models' => ['gpt-4o'],
            'status' => 'ready',
        ]);

        $result = $this->aiStudioService->testConnection($provider);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Mode demo', $result['message']);
        Http::assertNothingSent();
        $this->assertGreaterThan(0, $result['latency_ms']);

        $provider->refresh();
        $this->assertEquals('connected', $provider->status);
        $this->assertNotNull($provider->last_tested_at);
    }

    /**
     * White-box WB10: chat generates contextual academic responses based on user query keywords.
     */
    public function test_white_box_service_chat_academic_responses(): void
    {
        $provider = AiProvider::create([
            'name' => 'OpenAI Riset',
            'provider' => 'openai',
            'api_key' => 'sk-test-demo',
            'models' => ['gpt-4o'],
        ]);

        // 1. Methodology query
        $methodologyResult = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'Bagaimana metodologi penelitian yang baik?']]
        );
        $this->assertTrue($methodologyResult['success']);
        $this->assertStringContainsString('metodologi', strtolower($methodologyResult['content']));
        $this->assertEquals('gpt-4o', $methodologyResult['model']);

        // 2. Abstract query
        $abstractResult = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'Bantu buatkan abstrak jurnal']]
        );
        $this->assertTrue($abstractResult['success']);
        $this->assertStringContainsString('abstrak', strtolower($abstractResult['content']));

        // 3. Citation query
        $citationResult = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'Bagaimana format sitasi APA dan IEEE?']]
        );
        $this->assertTrue($citationResult['success']);
        $this->assertStringContainsString('apa 7th', strtolower($citationResult['content']));
    }

    /**
     * White-box WB11: Controller parseModelsInput handles comma-separated, newlines, and array inputs.
     */
    public function test_white_box_controller_parse_models_input(): void
    {
        $method = new \ReflectionMethod(AiStudioController::class, 'parseModelsInput');
        $method->setAccessible(true);

        // String with commas
        $parsed1 = $method->invoke($this->controller, 'gpt-4o, gpt-4o-mini, gpt-4-turbo');
        $this->assertEquals(['gpt-4o', 'gpt-4o-mini', 'gpt-4-turbo'], $parsed1);

        // String with newlines and duplicate spaces
        $parsed2 = $method->invoke($this->controller, "claude-3-5-sonnet\nclaude-3-5-haiku,\n  claude-3-opus  ");
        $this->assertEquals(['claude-3-5-sonnet', 'claude-3-5-haiku', 'claude-3-opus'], $parsed2);

        // Array input
        $parsed3 = $method->invoke($this->controller, ['gemini-2.0-flash', 'gemini-1.5-pro']);
        $this->assertEquals(['gemini-2.0-flash', 'gemini-1.5-pro'], $parsed3);
    }

    /**
     * White-box WB12: Controller bulkDestroyProviders deletes multiple records and returns formatted response.
     */
    public function test_white_box_bulk_destroy_providers_controller_logic(): void
    {
        $p1 = AiProvider::create([
            'name' => 'WB Bulk Target 1',
            'provider' => 'openai',
            'models' => ['gpt-4o'],
        ]);
        $p2 = AiProvider::create([
            'name' => 'WB Bulk Target 2',
            'provider' => 'gemini',
            'models' => ['gemini-2.0-flash'],
        ]);

        // 1. JSON Request Execution
        $request = Request::create('/panel/ai-studio/providers/bulk-destroy', 'POST', [
            'uuids' => [$p1->uuid, $p2->uuid],
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $this->controller->bulkDestroyProviders($request);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals(2, $data['count']);
        $this->assertStringContainsString('2 provider AI berhasil dihapus', $data['message']);

        // Check records are deleted
        $this->assertDatabaseMissing('ai_providers', ['id' => $p1->id]);
        $this->assertDatabaseMissing('ai_providers', ['id' => $p2->id]);

        // 2. Non-existent / empty list handling
        $emptyRequest = Request::create('/panel/ai-studio/providers/bulk-destroy', 'POST', [
            'uuids' => ['00000000-0000-0000-0000-000000000000'],
        ]);
        $emptyRequest->headers->set('Accept', 'application/json');

        $emptyResponse = $this->controller->bulkDestroyProviders($emptyRequest);
        $this->assertInstanceOf(JsonResponse::class, $emptyResponse);
        $this->assertEquals(422, $emptyResponse->getStatusCode());
    }

    /**
     * White-box WB13: Markdown formatting renders academic markup to standard semantic HTML.
     */
    public function test_white_box_markdown_formatting_on_chat_response(): void
    {
        $rawMarkdown = "# Judul Riset\n\n"
            ."**Definisi Operasional**: Merupakan *penjelasan spesifik* variabel.\n\n"
            ."- Poin Satu\n"
            ."- Poin Dua\n\n"
            ."> Hipotesis kerja diterima (p < 0.05).\n\n"
            .'Gunakan formula `Y = a + bX` untuk regresi.';

        $renderedHtml = Str::markdown($rawMarkdown);

        $this->assertStringContainsString('<h1>Judul Riset</h1>', $renderedHtml);
        $this->assertStringContainsString('<strong>Definisi Operasional</strong>', $renderedHtml);
        $this->assertStringContainsString('<em>penjelasan spesifik</em>', $renderedHtml);
        $this->assertStringContainsString('<ul>', $renderedHtml);
        $this->assertStringContainsString('<li>Poin Satu</li>', $renderedHtml);
        $this->assertStringContainsString('<blockquote>', $renderedHtml);
        $this->assertStringContainsString('<code>Y = a + bX</code>', $renderedHtml);
    }

    /**
     * White-box WB14: Controller storeProvider saves empty models array when models is omitted on create.
     */
    public function test_white_box_store_provider_omitted_models_defaults_to_empty_and_null(): void
    {
        $request = Request::create('/panel/ai-studio/providers', 'POST', [
            'name' => 'WB Provider Tanpa Model '.uniqid(),
            'provider' => 'groq',
            'base_url' => 'https://api.groq.com/openai/v1',
            // models omitted
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $this->controller->storeProvider($request);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals([], $data['provider']['models']);
        $this->assertNull($data['provider']['default_model']);
    }

    /**
     * White-box WB15: Controller updateProvider updates models via multiple choice array and sets default model.
     */
    public function test_white_box_update_provider_multiple_choice_models_and_default(): void
    {
        $provider = AiProvider::create([
            'name' => 'WB Update Multi Choice '.uniqid(),
            'provider' => 'anthropic',
            'models' => [],
            'default_model' => null,
        ]);

        $request = Request::create("/panel/ai-studio/providers/{$provider->uuid}/update", 'POST', [
            'name' => $provider->name.' (Edited)',
            'provider' => 'anthropic',
            'models' => ['claude-3-5-sonnet', 'claude-3-5-haiku', 'claude-3-opus'],
            'default_model' => 'claude-3-5-sonnet',
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $this->controller->updateProvider($request, $provider->uuid);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals(['claude-3-5-sonnet', 'claude-3-5-haiku', 'claude-3-opus'], $data['provider']['models']);
        $this->assertEquals('claude-3-5-sonnet', $data['provider']['default_model']);
    }

    /**
     * White-box WB16: Controller personalize view loads with providers and division of labor matrix.
     */
    public function test_white_box_personalize_view_loads_correctly(): void
    {
        $request = Request::create('/panel/ai-studio/personalize', 'GET');
        $view = $this->controller->personalize($request);

        $this->assertEquals('panel.ai-studio.personalize', $view->name());
        $this->assertArrayHasKey('providers', $view->getData());
        $this->assertArrayHasKey('selectedProvider', $view->getData());
        $this->assertArrayHasKey('divisionOfLabor', $view->getData());
        $this->assertArrayHasKey('transparencyMatrix', $view->getData());

        $division = $view->getData()['divisionOfLabor'];
        $this->assertArrayHasKey('frontier', $division);
        $this->assertArrayHasKey('worker', $division);
        $this->assertNotEmpty($division['frontier']['tasks']);
        $this->assertNotEmpty($division['worker']['tasks']);

        $matrix = $view->getData()['transparencyMatrix'];
        $this->assertCount(5, $matrix);
        $this->assertEquals('Brainstorming Ide & Kerangka Bab', $matrix[0]['name']);
        $this->assertEquals('Frontier Model', $matrix[0]['role']);
        $this->assertEquals('Penalaran Tinggi, Konteks Luas', $matrix[0]['allocation_characteristics']);
        $this->assertEquals('Menghindari halusinasi pada perumusan metodologi', $matrix[0]['transparency_reason']);
        $this->assertNotEmpty($matrix[0]['prompt_blueprint']);
    }

    /**
     * White-box WB17: Controller savePersonalize updates frontier and worker models successfully.
     */
    public function test_white_box_save_personalize_updates_models(): void
    {
        $provider = AiProvider::create([
            'name' => 'Provider Personalize Test '.uniqid(),
            'provider' => 'gemini',
            'models' => ['gemini-2.0-flash', 'gemini-1.5-pro', 'gemini-1.5-flash'],
            'default_model' => 'gemini-2.0-flash',
            'frontier_model' => 'gemini-2.0-flash',
            'worker_model' => 'gemini-2.0-flash',
        ]);

        $request = Request::create('/panel/ai-studio/personalize', 'POST', [
            'provider_uuid' => $provider->uuid,
            'frontier_model' => 'gemini-1.5-pro',
            'worker_model' => 'gemini-1.5-flash',
            'frontier_system_prompt' => 'Custom Frontier Directive Test',
            'worker_system_prompt' => 'Custom Worker Directive Test',
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $this->controller->savePersonalize($request);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals('gemini-1.5-pro', $data['provider']['frontier_model']);
        $this->assertEquals('gemini-1.5-flash', $data['provider']['worker_model']);
        $this->assertEquals('Custom Frontier Directive Test', $data['provider']['frontier_system_prompt']);
        $this->assertEquals('Custom Worker Directive Test', $data['provider']['worker_system_prompt']);

        $provider->refresh();
        $this->assertEquals('gemini-1.5-pro', $provider->frontier_model);
        $this->assertEquals('gemini-1.5-flash', $provider->worker_model);
        $this->assertEquals('Custom Frontier Directive Test', $provider->frontier_system_prompt);
        $this->assertEquals('Custom Worker Directive Test', $provider->worker_system_prompt);
    }

    /**
     * White-box WB17B: AiProvider prompt accessors return defaults when columns are null.
     */
    public function test_white_box_ai_provider_prompt_accessors_default_fallback(): void
    {
        $provider = AiProvider::create([
            'name' => 'Provider Prompt Fallback '.uniqid(),
            'provider' => 'gemini',
            'models' => ['gemini-2.0-flash'],
            'default_model' => 'gemini-2.0-flash',
        ]);

        $this->assertNull($provider->frontier_system_prompt);
        $this->assertNull($provider->worker_system_prompt);
        $this->assertStringContainsString('Spesialis Penalaran Akademik', $provider->active_frontier_system_prompt);
        $this->assertStringContainsString('Redaktur Leksikal Deterministik', $provider->active_worker_system_prompt);
    }

    /**
     * White-box WB18: Controller getProviderModels returns provider details and active model roles.
     */
    public function test_white_box_get_provider_models_endpoint(): void
    {
        $provider = AiProvider::create([
            'name' => 'Provider Get Models '.uniqid(),
            'provider' => 'openai',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
            'frontier_model' => 'gpt-4o',
            'worker_model' => 'gpt-4o-mini',
        ]);

        $response = $this->controller->getProviderModels($provider->uuid);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals($provider->uuid, $data['uuid']);
        $this->assertEquals('gpt-4o', $data['frontier_model']);
        $this->assertEquals('gpt-4o-mini', $data['worker_model']);
        $this->assertEquals(['gpt-4o', 'gpt-4o-mini'], $data['models']);
    }

    /**
     * White-box WB19: Controller index paginates providers with 5 items per page and preserves query parameters.
     */
    public function test_white_box_index_paginates_providers_with_five_per_page(): void
    {
        $unique = 'WB_Pag_'.uniqid();
        for ($i = 1; $i <= 6; $i++) {
            AiProvider::create([
                'name' => "WB Pag Provider {$i} {$unique}",
                'provider' => 'openai',
                'models' => ['gpt-4o'],
                'is_active' => true,
            ]);
        }

        $request = Request::create('/panel/ai-studio', 'GET', ['tab' => 'connections']);
        $view = $this->controller->index($request);

        $data = $view->getData();
        $this->assertArrayHasKey('providers', $data);

        $providers = $data['providers'];
        $this->assertInstanceOf(LengthAwarePaginator::class, $providers);
        $this->assertEquals(5, $providers->perPage());
        $this->assertGreaterThanOrEqual(6, $providers->total());
        $this->assertTrue($providers->hasPages());
        $this->assertEquals('connections', $data['activeTab']);
    }

    /**
     * White-box WB20: Service getEffectiveBaseUrl normalizes OpenAI-compatible URLs lacking /v1.
     */
    public function test_white_box_effective_base_url_normalization(): void
    {
        $this->assertEquals('http://localhost:20128/v1', $this->aiStudioService->getEffectiveBaseUrl('http://localhost:20128', 'custom'));
        $this->assertEquals('http://localhost:20128/v1', $this->aiStudioService->getEffectiveBaseUrl('http://localhost:20128/', 'openai'));
        $this->assertEquals('http://localhost:20128/v1', $this->aiStudioService->getEffectiveBaseUrl('http://localhost:20128/v1', 'custom'));
        $this->assertEquals('https://api.openai.com/v1', $this->aiStudioService->getEffectiveBaseUrl('https://api.openai.com/v1', 'openai'));
        $this->assertEquals('https://api.groq.com/openai/v1', $this->aiStudioService->getEffectiveBaseUrl('https://api.groq.com/openai/v1', 'groq'));
        $this->assertEquals('http://localhost:11434', $this->aiStudioService->getEffectiveBaseUrl('http://localhost:11434', 'ollama'));
    }

    /**
     * White-box WB21: Service fetchModels successfully probes and extracts models from OpenAI-compatible endpoint.
     */
    public function test_white_box_service_fetch_models_mocked(): void
    {
        Http::fake([
            'http://test-provider.local/v1/models' => Http::response([
                'object' => 'list',
                'data' => [
                    ['id' => 'model-alpha', 'object' => 'model'],
                    ['id' => 'model-beta', 'object' => 'model'],
                ],
            ], 200),
        ]);

        $result = $this->aiStudioService->fetchModels('custom', 'http://test-provider.local');

        $this->assertTrue($result['success']);
        $this->assertEquals(['model-alpha', 'model-beta'], $result['models']);
        $this->assertEquals('model-alpha', $result['default_model']);
        $this->assertEquals('http://test-provider.local/v1', $result['effective_base_url']);
    }

    /**
     * White-box WB22: Controller fetchModelsEndpoint validates and returns detected models JSON.
     */
    public function test_white_box_controller_fetch_models_endpoint(): void
    {
        Http::fake([
            'http://test-proxy.local/v1/models' => Http::response([
                'data' => [
                    ['id' => 'fast-reasoner'],
                    ['id' => 'lightweight-worker'],
                ],
            ], 200),
        ]);

        $request = Request::create('/panel/ai-studio/providers/fetch-models', 'POST', [
            'provider' => 'custom',
            'base_url' => 'http://test-proxy.local',
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = $this->controller->fetchModelsEndpoint($request);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals(['fast-reasoner', 'lightweight-worker'], $data['models']);
        $this->assertEquals('fast-reasoner', $data['default_model']);
    }

    /**
     * White-box WB23: Controller refreshProviderModels updates existing provider with remote models.
     */
    public function test_white_box_controller_refresh_provider_models(): void
    {
        Http::fake([
            'http://refreshable-server.local/v1/models' => Http::response([
                'data' => [
                    ['id' => 'gpt-custom-v1'],
                    ['id' => 'gpt-custom-v2'],
                ],
            ], 200),
        ]);

        $provider = AiProvider::create([
            'name' => 'Refreshable Provider '.uniqid(),
            'provider' => 'custom',
            'base_url' => 'http://refreshable-server.local',
            'models' => [],
        ]);

        $response = $this->controller->refreshProviderModels($provider->uuid);
        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals(['gpt-custom-v1', 'gpt-custom-v2'], $data['models']);

        $provider->refresh();
        $this->assertEquals(['gpt-custom-v1', 'gpt-custom-v2'], $provider->models);
        $this->assertEquals('gpt-custom-v1', $provider->default_model);
        $this->assertEquals('gpt-custom-v1', $provider->frontier_model);
        $this->assertEquals('gpt-custom-v2', $provider->worker_model);
        $this->assertEquals('connected', $provider->status);
    }

    /**
     * White-box WB24: executeLiveChat sends stream=false in payload and parses standard OpenAI completion.
     */
    public function test_white_box_execute_live_chat_sends_stream_false_and_parses_json(): void
    {
        Http::fake([
            'http://mock-ai.local/v1/chat/completions' => function (\Illuminate\Http\Client\Request $request) {
                $payload = $request->data();
                $this->assertArrayHasKey('stream', $payload);
                $this->assertFalse($payload['stream']);
                $this->assertEquals('test-model-v1', $payload['model']);

                return Http::response([
                    'id' => 'chatcmpl-test-123',
                    'choices' => [
                        [
                            'message' => [
                                'role' => 'assistant',
                                'content' => 'Halo! Ini respon simulasi live OpenAI.',
                            ],
                        ],
                    ],
                    'usage' => [
                        'total_tokens' => 312,
                    ],
                ], 200);
            },
        ]);

        $provider = new AiProvider([
            'name' => 'OpenAI Mock Provider',
            'provider' => 'openai',
            'base_url' => 'http://mock-ai.local/v1',
            'api_key' => 'live-key-xyz',
        ]);

        $result = $this->aiStudioService->executeLiveChat(
            $provider,
            'test-model-v1',
            [['role' => 'user', 'content' => 'halo']],
            null
        );

        $this->assertNotNull($result);
        $this->assertEquals('Halo! Ini respon simulasi live OpenAI.', $result['content']);
        $this->assertEquals(312, $result['tokens']);
    }

    /**
     * White-box WB25: executeLiveChat strips trailing 'data: [DONE]' sent by routers like 9Router.
     */
    public function test_white_box_execute_live_chat_parses_trailing_data_done(): void
    {
        $rawWithDone = '{"id":"9r-123","choices":[{"message":{"content":"\n\nHai! Respon dari 9router dengan trailing DONE."}}],"usage":{"total_tokens":555}}data: [DONE]';

        Http::fake([
            'http://localhost:20128/v1/chat/completions' => Http::response($rawWithDone, 200, [
                'Content-Type' => 'text/event-stream',
            ]),
        ]);

        $provider = new AiProvider([
            'name' => '9Router Live',
            'provider' => 'custom',
            'base_url' => 'http://localhost:20128/v1',
            'api_key' => 'live-9router-secret',
        ]);

        $result = $this->aiStudioService->executeLiveChat(
            $provider,
            'hk/agnes-2.5-flash',
            [['role' => 'user', 'content' => 'hai']],
            null
        );

        $this->assertNotNull($result);
        $this->assertEquals('Hai! Respon dari 9router dengan trailing DONE.', $result['content']);
        $this->assertEquals(555, $result['tokens']);
    }

    /**
     * White-box WB26: executeLiveChat parses multi-line SSE chunks when returned as event-stream.
     */
    public function test_white_box_execute_live_chat_parses_sse_stream_chunks(): void
    {
        $sseBody = "data: {\"choices\":[{\"delta\":{\"content\":\"Metodologi \"}}]}\n\n"
                 ."data: {\"choices\":[{\"delta\":{\"content\":\"penelitian \"}}]}\n\n"
                 ."data: {\"choices\":[{\"delta\":{\"content\":\"kuantitatif.\"}}]}\n\n"
                 ."data: [DONE]\n\n";

        Http::fake([
            'http://stream-proxy.local/v1/chat/completions' => Http::response($sseBody, 200, [
                'Content-Type' => 'text/event-stream',
            ]),
        ]);

        $provider = new AiProvider([
            'name' => 'Stream Proxy',
            'provider' => 'custom',
            'base_url' => 'http://stream-proxy.local/v1',
            'api_key' => 'live-stream-key',
        ]);

        $result = $this->aiStudioService->executeLiveChat(
            $provider,
            'stream-model',
            [['role' => 'user', 'content' => 'jelaskan metodologi']],
            null
        );

        $this->assertNotNull($result);
        $this->assertEquals('Metodologi penelitian kuantitatif.', $result['content']);
    }

    /**
     * White-box WB27: chat() gracefully falls back to academic simulator if live provider returns empty content.
     */
    public function test_white_box_chat_falls_back_when_live_response_has_empty_content(): void
    {
        // Returns 200 OK with empty content
        Http::fake([
            'http://empty-reply.local/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => '   ']],
                ],
            ], 200),
        ]);

        $provider = new AiProvider([
            'name' => 'Empty Reply Provider',
            'provider' => 'custom',
            'base_url' => 'http://empty-reply.local/v1',
            'api_key' => 'live-test-key-empty',
        ]);

        $result = $this->aiStudioService->chat(
            $provider,
            'model-empty',
            [['role' => 'user', 'content' => 'Bantu buat abstrak penelitian']]
        );

        $this->assertTrue($result['success']);
        // Content must NOT be empty string!
        $this->assertNotEmpty($result['content']);
        $this->assertGreaterThan(20, strlen($result['content']));
    }

    /**
     * White-box WB28: generateAcademicResponse provides contextual responses for publication, hypothesis, and greetings.
     */
    public function test_white_box_generate_academic_response_contextual_topics(): void
    {
        $provider = new AiProvider([
            'name' => 'Academic Helper AI',
            'provider' => 'openai',
            'api_key' => 'sk-test-demo',
        ]);

        // 1. Publication assistance query
        $resPub = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'bagaimana cara kamu membantu saya dalam pembuatan publikasi ilmiah']]
        );
        $this->assertTrue($resPub['success']);
        $this->assertStringContainsString('publikasi ilmiah', strtolower($resPub['content']));
        $this->assertStringContainsString('imrad', strtolower($resPub['content']));

        // 2. Hypothesis query
        $resHyp = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'tolong buatkan hipotesis penelitian']]
        );
        $this->assertTrue($resHyp['success']);
        $this->assertStringContainsString('hipotesis', strtolower($resHyp['content']));

        // 3. Greeting query
        $resGreet = $this->aiStudioService->chat(
            $provider,
            'gpt-4o',
            [['role' => 'user', 'content' => 'halo']]
        );
        $this->assertTrue($resGreet['success']);
        $this->assertStringContainsString('halo', strtolower($resGreet['content']));
    }

    /**
     * White-box WB29: executeLiveChat returns transparent warning notice on upstream HTTP 503 error.
     */
    public function test_white_box_execute_live_chat_returns_warning_on_503_upstream(): void
    {
        Http::fake([
            'http://upstream-error.local/v1/chat/completions' => Http::response([
                'error' => [
                    'message' => 'HolverAI Upstream: All configured upstream providers failed for this model.',
                ],
            ], 503),
        ]);

        $provider = new AiProvider([
            'name' => 'Upstream Test Provider',
            'provider' => 'openai',
            'base_url' => 'http://upstream-error.local/v1',
            'api_key' => 'live-upstream-key',
        ]);

        $result = $this->aiStudioService->executeLiveChat(
            $provider,
            'test-model-503',
            [['role' => 'user', 'content' => 'halo']],
            null
        );

        $this->assertNotNull($result);
        $this->assertStringContainsString('HTTP 503', $result['content']);
        $this->assertStringContainsString('Pemberitahuan Upstream Server', $result['content']);
    }

    /**
     * White-box WB30: AiChatSession messages relation preserves ascending ID chronological ordering.
     */
    public function test_white_box_ai_chat_session_messages_preserves_chronological_order(): void
    {
        $session = AiChatSession::create([
            'title' => 'Order Test Session '.uniqid(),
            'model' => 'gpt-4o',
        ]);

        $msg1 = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'Pertanyaan awal nomor 1',
        ]);

        $msg2 = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Jawaban asisten nomor 1',
        ]);

        $msg3 = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'Pertanyaan lanjutan nomor 2',
        ]);

        $messages = $session->messages()->get();
        $this->assertCount(3, $messages);
        $this->assertEquals($msg1->id, $messages[0]->id);
        $this->assertEquals($msg2->id, $messages[1]->id);
        $this->assertEquals($msg3->id, $messages[2]->id);
    }

    /**
     * White-box WB31: AiProvider blueprint_prompts attribute casting and getBlueprintPrompt helper.
     */
    public function test_white_box_ai_provider_blueprint_prompts_casting_and_helper(): void
    {
        $provider = AiProvider::create([
            'name' => 'Blueprint Provider '.uniqid(),
            'provider' => 'openai',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
            'blueprint_prompts' => [
                'brainstorming' => 'Kustomisasi Blueprint Brainstorming: {{topic}}',
            ],
        ]);

        $this->assertIsArray($provider->blueprint_prompts);
        $this->assertEquals('Kustomisasi Blueprint Brainstorming: {{topic}}', $provider->getBlueprintPrompt('brainstorming'));
        $this->assertNull($provider->getBlueprintPrompt('grammar'));
        $this->assertEquals('Default fallback', $provider->getBlueprintPrompt('grammar', 'Default fallback'));
    }

    /**
     * White-box WB32: getDefaultBlueprintPrompts returns all five standardized workflows.
     */
    public function test_white_box_get_default_blueprint_prompts_structure(): void
    {
        $defaults = $this->controller->getDefaultBlueprintPrompts();

        $this->assertIsArray($defaults);
        $this->assertArrayHasKey('brainstorming', $defaults);
        $this->assertArrayHasKey('elaborate', $defaults);
        $this->assertArrayHasKey('grammar', $defaults);
        $this->assertArrayHasKey('citation', $defaults);
        $this->assertArrayHasKey('summarize', $defaults);

        $this->assertStringContainsString('{{topic}}', $defaults['brainstorming']['blueprint']);
        $this->assertStringContainsString('{{selection}}', $defaults['elaborate']['blueprint']);
        $this->assertStringContainsString('{{text}}', $defaults['grammar']['blueprint']);
        $this->assertStringContainsString('{{reference_data}}', $defaults['citation']['blueprint']);
        $this->assertStringContainsString('{{context}}', $defaults['summarize']['blueprint']);
    }

    /**
     * White-box WB33: compileBlueprintPrompt correctly substitutes dynamic tokens or appends payload.
     */
    public function test_white_box_compile_blueprint_prompt_substitutions(): void
    {
        // 1. Placeholder replacement
        $template = 'Analisis topik berikut: {{topic}}. Berikan hipotesis ilmiah.';
        $compiled = $this->controller->compileBlueprintPrompt($template, 'Kecerdasan Buatan dalam Diagnosa Medis', 'brainstorming');
        $this->assertEquals('Analisis topik berikut: Kecerdasan Buatan dalam Diagnosa Medis. Berikan hipotesis ilmiah.', $compiled);

        // 2. Selection replacement
        $templateSel = 'Kembangkan paragraf: {{selection}}';
        $compiledSel = $this->controller->compileBlueprintPrompt($templateSel, 'Data awal menunjukkan korelasi positif.', 'elaborate');
        $this->assertEquals('Kembangkan paragraf: Data awal menunjukkan korelasi positif.', $compiledSel);

        // 3. Fallback append when template has no matching placeholder
        $templateRaw = 'Koreksi seluruh teks akademik di bawah ini.';
        $compiledRaw = $this->controller->compileBlueprintPrompt($templateRaw, 'analisa data dilakukan dengan sistim komputer', 'grammar');
        $this->assertStringContainsString('Koreksi seluruh teks akademik di bawah ini.', $compiledRaw);
        $this->assertStringContainsString('analisa data dilakukan dengan sistim komputer', $compiledRaw);
    }

    /**
     * White-box WB34: saveBlueprintPrompt updates database and allows resetting to system default.
     */
    public function test_white_box_save_and_reset_blueprint_prompt(): void
    {
        $provider = AiProvider::create([
            'name' => 'Save Blueprint Provider '.uniqid(),
            'provider' => 'openai',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
            'frontier_model' => 'gpt-4o',
            'worker_model' => 'gpt-4o-mini',
            'is_active' => true,
        ]);

        // 1. Save custom blueprint prompt
        $customPrompt = 'Instruksi PUEBI kustom: Koreksi hanya kata tidak baku {{text}}';
        $saveReq = Request::create('/panel/ai-studio/personalize/blueprint/save', 'POST', [
            'provider_uuid' => $provider->uuid,
            'flow_id' => 'grammar',
            'prompt_blueprint' => $customPrompt,
            'action' => 'save',
        ]);

        $saveResponse = $this->controller->saveBlueprintPrompt($saveReq);
        $this->assertInstanceOf(JsonResponse::class, $saveResponse);
        $data = $saveResponse->getData(true);
        $this->assertTrue($data['success']);
        $this->assertTrue($data['is_customized']);

        $provider->refresh();
        $this->assertEquals($customPrompt, $provider->getBlueprintPrompt('grammar'));

        // 2. Reset blueprint prompt to default
        $resetReq = Request::create('/panel/ai-studio/personalize/blueprint/save', 'POST', [
            'provider_uuid' => $provider->uuid,
            'flow_id' => 'grammar',
            'action' => 'reset',
        ]);

        $resetResponse = $this->controller->saveBlueprintPrompt($resetReq);
        $resetData = $resetResponse->getData(true);
        $this->assertTrue($resetData['success']);
        $this->assertFalse($resetData['is_customized']);
        $this->assertNotEmpty($resetData['prompt_blueprint']);

        $provider->refresh();
        $this->assertNull($provider->getBlueprintPrompt('grammar'));
    }

    /**
     * White-box WB35: testBlueprintPrompt routes Frontier role for brainstorming and Worker role for grammar.
     */
    public function test_white_box_test_blueprint_prompt_routes_correct_model_role(): void
    {
        $provider = AiProvider::create([
            'name' => 'Test Role Provider '.uniqid(),
            'provider' => 'openai',
            'models' => ['gpt-4o-frontier', 'gpt-4o-mini-worker'],
            'default_model' => 'gpt-4o-frontier',
            'frontier_model' => 'gpt-4o-frontier',
            'worker_model' => 'gpt-4o-mini-worker',
            'is_active' => true,
        ]);

        $mockService = \Mockery::mock(AiStudioService::class);

        // Expectation 1: Brainstorming flow must use Frontier Model (gpt-4o-frontier)
        $mockService->shouldReceive('chat')
            ->once()
            ->withArgs(function ($prov, $model, $messages = null, $systemPrompt = null) {
                return $model === 'gpt-4o-frontier';
            })
            ->andReturn([
                'content' => "## Hipotesis Penelitian\n1. Korelasi positif ditemukan.",
                'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 20, 'total_tokens' => 70],
                'model' => 'gpt-4o-frontier',
            ]);

        // Expectation 2: Grammar flow must use Worker Model (gpt-4o-mini-worker)
        $mockService->shouldReceive('chat')
            ->once()
            ->withArgs(function ($prov, $model, $messages = null, $systemPrompt = null) {
                return $model === 'gpt-4o-mini-worker';
            })
            ->andReturn([
                'content' => 'analisis data dilakukan dengan sistem komputer',
                'usage' => ['prompt_tokens' => 25, 'completion_tokens' => 10, 'total_tokens' => 35],
                'model' => 'gpt-4o-mini-worker',
            ]);

        $testController = new AiStudioController($mockService);

        // Test Brainstorming (Frontier)
        $reqFrontier = Request::create('/panel/ai-studio/personalize/blueprint/test', 'POST', [
            'provider_uuid' => $provider->uuid,
            'flow_id' => 'brainstorming',
            'input_payload' => 'Uji topik AI',
        ]);
        $resFrontier = $testController->testBlueprintPrompt($reqFrontier);
        $dataFrontier = $resFrontier->getData(true);
        $this->assertTrue($dataFrontier['success']);
        $this->assertEquals('Frontier Model', $dataFrontier['role']);
        $this->assertEquals('gpt-4o-frontier', $dataFrontier['model_used']);
        $this->assertStringContainsString('<h2>Hipotesis Penelitian</h2>', $dataFrontier['formatted_content']);

        // Test Grammar (Worker)
        $reqWorker = Request::create('/panel/ai-studio/personalize/blueprint/test', 'POST', [
            'provider_uuid' => $provider->uuid,
            'flow_id' => 'grammar',
            'input_payload' => 'analisa data',
        ]);
        $resWorker = $testController->testBlueprintPrompt($reqWorker);
        $dataWorker = $resWorker->getData(true);
        $this->assertTrue($dataWorker['success']);
        $this->assertEquals('Worker Model', $dataWorker['role']);
        $this->assertEquals('gpt-4o-mini-worker', $dataWorker['model_used']);
    }
}
