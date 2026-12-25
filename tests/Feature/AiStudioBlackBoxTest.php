<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiStudioBlackBoxTest extends TestCase
{
    public function test_connection_counts_only_include_enabled_providers_and_distinguish_demo_from_verified(): void
    {
        AiProvider::factory()->create(['api_key' => 'sk-demo-example', 'status' => 'connected', 'last_tested_at' => now()]);
        foreach ([
            ['connected', now(), true],
            ['connected', null, true],
            ['error', now(), true],
            ['connected', now(), false],
        ] as [$state, $testedAt, $enabled]) {
            AiProvider::factory()->create([
                'api_key' => null,
                'status' => $state,
                'last_tested_at' => $testedAt,
                'is_active' => $enabled,
            ]);
        }

        $response = $this->get('/panel/ai-studio?tab=connections')->assertOk();
        $this->assertEquals(
            ['demo' => 1, 'ready' => 1, 'failed' => 1, 'untested' => 1],
            $response->viewData('connectionCounts')->all()
        );
    }

    /**
     * Black-box BB01: Panel layout sidebar renders AI Studio navigation links and badges.
     */
    public function test_black_box_sidebar_renders_ai_studio_navigation(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        // Sidebar should contain AI Studio group and items
        $response->assertSee('AI Studio', false);
        $response->assertSee('Koneksi Provider', false);
        $response->assertSee('Obrolan AI Studio', false);
        $response->assertSee(route('panel.ai-studio.index', ['tab' => 'connections']), false);
        $response->assertSee(route('panel.ai-studio.index', ['tab' => 'chat']), false);
    }

    /**
     * Black-box BB02: AI Studio routes load successfully and redirect subroutes properly.
     */
    public function test_black_box_ai_studio_routes_load_and_redirect(): void
    {
        // Direct index
        $resIndex = $this->get('/panel/ai-studio');
        $resIndex->assertStatus(200);
        $resIndex->assertSee('AI Studio');
        $resIndex->assertSee('Koneksi Provider');
        $resIndex->assertSee('Obrolan AI Studio');

        // Connections redirect
        $resConn = $this->get('/panel/ai-studio/connections');
        $resConn->assertRedirect('/panel/ai-studio?tab=connections');

        // Chat redirect
        $resChat = $this->get('/panel/ai-studio/chat');
        $resChat->assertRedirect('/panel/ai-studio?tab=chat');
    }

    /**
     * Black-box BB03: Connection tab renders table, metric cards, and modal triggers.
     */
    public function test_black_box_connection_tab_elements_render(): void
    {
        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        // Metrics
        $response->assertSee('Total Provider');
        $response->assertSee('Provider Aktif');
        $response->assertSee('Model Terdaftar');

        // Table
        $response->assertSee('id="providers-table-body"', false);
        $response->assertSee('id="btn-add-provider"', false);
        $response->assertSee('Tambah Provider Baru', false);

        // Modal elements
        $response->assertSee('id="modal-provider"', false);
        $response->assertSee('id="form-provider"', false);
        $response->assertSee('id="input-provider-driver"', false);
        $response->assertSee('id="input-provider-name"', false);
        $response->assertSee('id="input-provider-models"', false);
    }

    /**
     * Black-box BB04: End-to-end add AI Provider via POST endpoint.
     */
    public function test_black_box_e2e_add_ai_provider(): void
    {
        $uniqueName = 'DeepSeek LLM Studio '.uniqid();
        $payload = [
            'name' => $uniqueName,
            'provider' => 'custom',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => 'sk-test-deepseek-key-9876',
            'models' => 'deepseek-chat, deepseek-reasoner',
            'default_model' => 'deepseek-chat',
            'is_active' => true,
        ];

        // 1. Via JSON request
        $jsonResponse = $this->postJson('/panel/ai-studio/providers', $payload);
        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJson(['success' => true]);

        // Verify database persistence
        $this->assertDatabaseHas('ai_providers', [
            'name' => $uniqueName,
            'provider' => 'custom',
            'default_model' => 'deepseek-chat',
            'is_active' => 1,
        ]);

        $created = AiProvider::where('name', $uniqueName)->first();
        $this->assertEquals(['deepseek-chat', 'deepseek-reasoner'], $created->models);

        // 2. Via standard web form redirect
        $uniqueName2 = 'Groq Ultrafast '.uniqid();
        $webResponse = $this->post('/panel/ai-studio/providers', [
            'name' => $uniqueName2,
            'provider' => 'groq',
            'base_url' => 'https://api.groq.com/openai/v1',
            'api_key' => 'gsk-test-1234',
            'models' => 'llama-3.3-70b-versatile',
            'is_active' => true,
        ]);
        $webResponse->assertRedirect('/panel/ai-studio?tab=connections');
        $this->assertDatabaseHas('ai_providers', ['name' => $uniqueName2]);
    }

    /**
     * Black-box BB05: End-to-end update AI Provider.
     */
    public function test_black_box_e2e_update_ai_provider(): void
    {
        $provider = AiProvider::create([
            'name' => 'Original Gemini',
            'provider' => 'gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'api_key' => 'AIzaSy-original-key',
            'models' => ['gemini-1.5-flash'],
            'default_model' => 'gemini-1.5-flash',
            'is_active' => true,
        ]);

        $updatePayload = [
            'name' => 'Updated Gemini 2.0 Pro',
            'provider' => 'gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'api_key' => '', // Leave blank to retain existing key
            'models' => 'gemini-2.0-flash, gemini-1.5-pro',
            'default_model' => 'gemini-2.0-flash',
            'is_active' => true,
        ];

        $response = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/update", $updatePayload);
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $provider->refresh();
        $this->assertEquals('Updated Gemini 2.0 Pro', $provider->name);
        $this->assertEquals(['gemini-2.0-flash', 'gemini-1.5-pro'], $provider->models);
        $this->assertEquals('gemini-2.0-flash', $provider->default_model);
        // Retains original key
        $this->assertEquals('AIzaSy-original-key', $provider->api_key);
    }

    /**
     * Black-box BB06: End-to-end toggle AI Provider active/inactive status.
     */
    public function test_black_box_e2e_toggle_ai_provider_status(): void
    {
        $provider = AiProvider::create([
            'name' => 'Toggleable Provider',
            'provider' => 'ollama',
            'models' => ['llama3.2'],
            'is_active' => true,
        ]);

        $response = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/toggle");
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'is_active' => false]);

        $provider->refresh();
        $this->assertFalse($provider->is_active);

        // Toggle back to active
        $response2 = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/toggle");
        $response2->assertStatus(200);
        $response2->assertJson(['success' => true, 'is_active' => true]);

        $provider->refresh();
        $this->assertTrue($provider->is_active);
    }

    /**
     * Black-box BB07: End-to-end test AI Provider connection endpoint.
     */
    public function test_black_box_e2e_test_connection(): void
    {
        $provider = AiProvider::create([
            'name' => 'Testable Provider',
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-test-sample-key',
            'models' => ['gpt-4o'],
            'status' => 'ready',
        ]);

        $response = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/test");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'latency_ms',
        ]);
        $response->assertJson(['success' => false, 'demo' => true]);
    }

    /**
     * Black-box BB08: End-to-end delete AI Provider.
     */
    public function test_black_box_e2e_delete_ai_provider(): void
    {
        $provider = AiProvider::create([
            'name' => 'Deletable Provider',
            'provider' => 'custom',
            'models' => ['custom-1'],
        ]);

        $uuid = $provider->uuid;
        $response = $this->deleteJson("/panel/ai-studio/providers/{$uuid}");
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseMissing('ai_providers', ['uuid' => $uuid]);
    }

    /**
     * Black-box BB09: GET /panel/ai-studio/providers/list returns active providers with models.
     */
    public function test_black_box_get_active_providers_list_json(): void
    {
        $provider = AiProvider::create([
            'name' => 'Active List Provider',
            'provider' => 'openai',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
            'is_active' => true,
        ]);

        $response = $this->getJson('/panel/ai-studio/providers/list');
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $data = $response->json('providers');
        $this->assertNotEmpty($data);

        $found = collect($data)->firstWhere('uuid', $provider->uuid);
        $this->assertNotNull($found);
        $this->assertEquals(['gpt-4o', 'gpt-4o-mini'], $found['models']);
        $this->assertEquals('gpt-4o', $found['default_model']);
    }

    /**
     * Black-box BB10: Chat tab UI renders provider select, model select, and interactive input.
     */
    public function test_black_box_chat_tab_ui_renders_controls(): void
    {
        $response = $this->get('/panel/ai-studio?tab=chat');
        $response->assertStatus(200);

        // Dropdowns & Controls
        $response->assertSee('id="chat-provider-select"', false);
        $response->assertSee('id="chat-model-select"', false);
        $response->assertSee('id="chat-system-preset"', false);
        $response->assertSee('id="chat-messages-container"', false);
        $response->assertSee('id="chat-user-input"', false);
        $response->assertSee('id="btn-chat-send"', false);
        $response->assertSee('Sesi Baru', false);
    }

    /**
     * Black-box BB11: End-to-end chat execution sends prompt to selected provider & model.
     */
    public function test_black_box_e2e_send_chat_message_success(): void
    {
        $provider = AiProvider::create([
            'name' => 'Chat Production Provider',
            'provider' => 'openai',
            'api_key' => 'sk-test-demo',
            'models' => ['gpt-4o', 'gpt-4o-mini'],
            'default_model' => 'gpt-4o',
            'is_active' => true,
        ]);

        $userPrompt = 'Bagaimana merancang abstrak skripsi yang memenuhi standar IMRaD?';
        $payload = [
            'provider_uuid' => $provider->uuid,
            'model' => 'gpt-4o',
            'message' => $userPrompt,
            'system_prompt' => 'Anda adalah asisten akademik.',
        ];

        $response = $this->postJson('/panel/ai-studio/chat/send', $payload);
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $responseData = $response->json();
        $this->assertNotEmpty($responseData['session_uuid']);
        $this->assertEquals('user', $responseData['user_message']['role']);
        $this->assertEquals($userPrompt, $responseData['user_message']['content']);

        $this->assertEquals('assistant', $responseData['assistant_message']['role']);
        $this->assertNotEmpty($responseData['assistant_message']['content']);
        $this->assertEquals('gpt-4o', $responseData['assistant_message']['model_used']);
        $this->assertEquals($provider->name, $responseData['assistant_message']['provider_name']);

        // Check database persistence
        $this->assertDatabaseHas('ai_chat_messages', [
            'role' => 'user',
            'content' => $userPrompt,
            'model_used' => 'gpt-4o',
        ]);

        $this->assertDatabaseHas('ai_chat_messages', [
            'role' => 'assistant',
            'model_used' => 'gpt-4o',
            'provider_name' => $provider->name,
        ]);
    }

    /**
     * Black-box BB12: Sending chat message with inactive provider fails with 422.
     */
    public function test_black_box_chat_with_inactive_provider_rejected(): void
    {
        $inactiveProvider = AiProvider::create([
            'name' => 'Disabled Provider',
            'provider' => 'openai',
            'models' => ['gpt-4o'],
            'is_active' => false,
        ]);

        $response = $this->postJson('/panel/ai-studio/chat/send', [
            'provider_uuid' => $inactiveProvider->uuid,
            'model' => 'gpt-4o',
            'message' => 'Tes pesan',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('non-aktif', $response->json('message'));
    }

    /**
     * Black-box BB13: Sending chat message with invalid/missing provider returns 404.
     */
    public function test_black_box_chat_with_missing_provider_returns_404(): void
    {
        $response = $this->postJson('/panel/ai-studio/chat/send', [
            'provider_uuid' => (string) Str::uuid(),
            'model' => 'gpt-4o',
            'message' => 'Pesan ke provider tidak ada',
        ]);

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
        ]);
    }

    /**
     * Black-box BB14: End-to-end clear/reset chat session initializes fresh session.
     */
    public function test_black_box_e2e_clear_chat_session(): void
    {
        $session = AiChatSession::create([
            'title' => 'Sesi Obrolan Lama',
            'model' => 'gpt-4o',
        ]);

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => 'Pesan lama',
        ]);

        $response = $this->postJson('/panel/ai-studio/chat/clear', [
            'session_uuid' => $session->uuid,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertNotEmpty($response->json('session_uuid'));
        $this->assertNotEquals($session->uuid, $response->json('session_uuid'));

        // Old session removed
        $this->assertDatabaseMissing('ai_chat_sessions', ['id' => $session->id]);
    }

    /**
     * Black-box BB15: Form validation prevents invalid provider creation when required fields are missing.
     */
    public function test_black_box_provider_validation_rules(): void
    {
        // Missing name and provider driver
        $response = $this->postJson('/panel/ai-studio/providers', [
            'base_url' => 'https://api.openai.com/v1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'provider']);
    }

    /**
     * Black-box BB16: Adding a provider without models saves empty models and renders "model belum didaftarkan" default badge.
     */
    public function test_black_box_add_provider_without_models_renders_model_belum_didaftarkan(): void
    {
        $uniqueName = 'Provider Tanpa Model '.uniqid();
        $response = $this->postJson('/panel/ai-studio/providers', [
            'name' => $uniqueName,
            'provider' => 'gemini',
            'api_key' => 'AIzaSy-test-key-12345',
            // models is deliberately omitted on creation
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Assert database record has empty models and null default_model
        $provider = AiProvider::where('name', $uniqueName)->first();
        $this->assertNotNull($provider);
        $this->assertEmpty($provider->models);
        $this->assertNull($provider->default_model);

        // Assert connections table renders "model belum didaftarkan"
        $tableResponse = $this->get('/panel/ai-studio?tab=connections');
        $tableResponse->assertStatus(200);
        $tableResponse->assertSee($uniqueName);
        $tableResponse->assertSee('model belum didaftarkan', false);
        $tableResponse->assertSee('empty-models-badge', false);
    }

    /**
     * Black-box BB17: Provider modal contains searchable multiple-choice models container hidden by default.
     */
    public function test_black_box_modal_structure_hides_models_by_default(): void
    {
        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        // Container is hidden by default for "Tambah Provider Baru"
        $response->assertSee('id="container-provider-models" class="space-y-3 pt-3 border-t border-rule hidden"', false);

        // Search input for multiple choice models
        $response->assertSee('id="model-search-input"', false);
        $response->assertSee('placeholder="Cari model dalam koneksi ini..."', false);

        // Scrollable multiple choice container
        $response->assertSee('id="model-multiselect-container"', false);

        // Selected models counter badge & chips container
        $response->assertSee('id="selected-models-count-badge"', false);
        $response->assertSee('id="container-selected-models-chips"', false);

        // Dynamic default model dropdown
        $response->assertSee('id="input-provider-default-model"', false);
    }

    /**
     * Black-box BB18: End-to-end update provider with multiple choice models selection.
     */
    public function test_black_box_e2e_edit_provider_models_via_multiple_choice(): void
    {
        $provider = AiProvider::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Provider Edit Test '.uniqid(),
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-test-secret',
            'models' => [],
            'default_model' => null,
            'is_active' => true,
            'status' => 'ready',
        ]);

        // Initially renders "model belum didaftarkan"
        $initResponse = $this->get('/panel/ai-studio?tab=connections');
        $initResponse->assertSee($provider->name);
        $initResponse->assertSee('model belum didaftarkan', false);

        // User edits provider and selects multiple models (e.g. gpt-4o, gpt-4o-mini, o3-mini)
        $updateResponse = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/update", [
            'name' => $provider->name.' Updated',
            'provider' => 'openai',
            'models' => ['gpt-4o', 'gpt-4o-mini', 'o3-mini'],
            'default_model' => 'gpt-4o',
        ]);

        $updateResponse->assertStatus(200);
        $updateResponse->assertJson(['success' => true]);

        // Provider now has models stored and default model selected
        $provider->refresh();
        $this->assertEquals(['gpt-4o', 'gpt-4o-mini', 'o3-mini'], $provider->models);
        $this->assertEquals('gpt-4o', $provider->default_model);

        // Table now displays selected model badges instead of "model belum didaftarkan"
        $afterResponse = $this->get('/panel/ai-studio?tab=connections');
        $afterResponse->assertSee('gpt-4o');
        $afterResponse->assertSee('gpt-4o-mini');
        $afterResponse->assertSee('o3-mini');
    }

    /**
     * Black-box BB16: Multiple choice UI renders checkboxes and bulk actions bar on connections tab.
     */
    public function test_black_box_multiple_choice_ui_renders_on_providers_table(): void
    {
        $unique = 'BulkProv_'.uniqid();
        $p1 = AiProvider::create([
            'name' => "Provider One {$unique}",
            'provider' => 'openai',
            'models' => ['gpt-4o'],
            'is_active' => true,
        ]);
        $p2 = AiProvider::create([
            'name' => "Provider Two {$unique}",
            'provider' => 'gemini',
            'models' => ['gemini-2.0-flash'],
            'is_active' => true,
        ]);

        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        // 1. Select All Checkbox in table header
        $response->assertSee('id="select-all-providers"', false);
        $response->assertSee('Pilih semua provider pada halaman ini', false);

        // 2. Individual row checkboxes
        $response->assertSee("value=\"{$p1->uuid}\"", false);
        $response->assertSee("value=\"{$p2->uuid}\"", false);
        $response->assertSee('class="provider-checkbox', false);

        // 3. Bulk actions bar container
        $response->assertSee('id="bulk-actions-bar"', false);
        $response->assertSee('id="bulk-selected-count"', false);
        $response->assertSee('id="btn-clear-selection"', false);
        $response->assertSee('Batalkan Pilihan', false);

        // 4. Bulk Delete Button with red styling
        $response->assertSee('id="btn-bulk-destroy"', false);
        $response->assertSee('Hapus Terpilih', false);

        // 5. Hidden form containers
        $response->assertSee('id="form-bulk-destroy"', false);
        $response->assertSee('id="form-single-destroy"', false);
    }

    /**
     * Black-box BB17: Custom delete confirmation modal uses theme styling matching documents modal.
     */
    public function test_black_box_custom_delete_modal_on_provider_page(): void
    {
        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        // Destructive actions use the editorial warning palette.
        $response->assertSee('id="modal-custom-delete-alert"', false);
        $response->assertSee('border-2 border-rule', false);
        $response->assertSee('bg-annotation text-editorial', false);
        $response->assertSee('bg-annotation border border-rule', false);
        $response->assertSee('bg-rose-600 hover:bg-rose-700', false);
        $response->assertSee('id="btn-confirm-delete-action"', false);
        $response->assertSee('Konfirmasi Hapus Provider AI', false);
        $response->assertSee('Tindakan ini permanen', false);

        // Single delete trigger calls openSingleDeleteModal
        $response->assertSee('openSingleDeleteModal', false);
    }

    /**
     * Black-box BB18: End-to-end bulk delete multiple providers via POST endpoint.
     */
    public function test_black_box_e2e_bulk_destroy_providers(): void
    {
        $tag = 'BulkDelete_'.uniqid();
        $p1 = AiProvider::create([
            'name' => "Batch AI 1 {$tag}",
            'provider' => 'openai',
            'models' => ['model-1'],
        ]);
        $p2 = AiProvider::create([
            'name' => "Batch AI 2 {$tag}",
            'provider' => 'gemini',
            'models' => ['model-2'],
        ]);
        $p3 = AiProvider::create([
            'name' => "Keep AI {$tag}",
            'provider' => 'anthropic',
            'models' => ['model-3'],
        ]);

        // 1. JSON Request Bulk Destroy
        $jsonResponse = $this->postJson('/panel/ai-studio/providers/bulk-destroy', [
            'uuids' => [$p1->uuid, $p2->uuid],
        ]);

        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJson([
            'success' => true,
            'count' => 2,
        ]);

        $this->assertDatabaseMissing('ai_providers', ['id' => $p1->id]);
        $this->assertDatabaseMissing('ai_providers', ['id' => $p2->id]);
        $this->assertDatabaseHas('ai_providers', ['id' => $p3->id]);

        // 2. Form redirect mode with flash message
        $p4 = AiProvider::create([
            'name' => "Batch AI 4 {$tag}",
            'provider' => 'groq',
            'models' => ['model-4'],
        ]);

        $webResponse = $this->post('/panel/ai-studio/providers/bulk-destroy', [
            'uuids' => [$p4->uuid],
        ]);

        $webResponse->assertRedirect('/panel/ai-studio?tab=connections');
        $webResponse->assertSessionHas('status', '1 provider AI berhasil dihapus.');
        $this->assertDatabaseMissing('ai_providers', ['id' => $p4->id]);

        // 3. Validation failure when empty
        $invalidResponse = $this->postJson('/panel/ai-studio/providers/bulk-destroy', [
            'uuids' => [],
        ]);
        $invalidResponse->assertStatus(422);
    }

    /**
     * Black-box BB19: Chat tab renders searchable provider select with search input inside select dropdown.
     */
    public function test_black_box_searchable_provider_select_in_chat(): void
    {
        $provider = AiProvider::create([
            'name' => 'Searchable LLM '.uniqid(),
            'provider' => 'openai',
            'models' => ['gpt-4o'],
            'is_active' => true,
        ]);

        $response = $this->get('/panel/ai-studio?tab=chat');
        $response->assertStatus(200);

        // 1. Searchable wrapper and trigger
        $response->assertSee('id="chat-provider-searchable-wrapper"', false);
        $response->assertSee('id="chat-provider-search-trigger"', false);
        $response->assertSee('id="chat-provider-dropdown"', false);

        // 2. Search input inside select dropdown
        $response->assertSee('id="chat-provider-search-input"', false);
        $response->assertSee('placeholder="Cari AI provider..."', false);
        $response->assertSee('oninput="filterProviderOptions()"', false);

        // 3. Options list & items
        $response->assertSee('id="chat-provider-options-list"', false);
        $response->assertSee('class="provider-option-item', false);
        $response->assertSee($provider->name, false);
        $response->assertSee('id="chat-provider-empty-result"', false);
        $response->assertSee('Provider tidak ditemukan', false);

        // 4. Native select retained for full programmatic synchronization
        $response->assertSee('id="chat-provider-select"', false);
    }

    /**
     * Black-box BB20: Chat messages and AI responses are formatted and rendered as Markdown.
     */
    public function test_black_box_ai_studio_chat_response_renders_markdown(): void
    {
        $provider = AiProvider::create([
            'name' => 'Markdown Output Provider',
            'provider' => 'openai',
            'api_key' => 'sk-test-demo',
            'models' => ['gpt-4o'],
            'default_model' => 'gpt-4o',
            'is_active' => true,
        ]);

        $session = AiChatSession::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Sesi Markdown Test',
            'ai_provider_id' => $provider->id,
            'model' => 'gpt-4o',
        ]);

        // Pre-create an assistant message containing rich markdown
        $markdownContent = "## Telaah Metodologi Ilmiah\n\n"
            ."Berikut rekomendasi rancangan:\n"
            ."- **Uji Validitas**: Menggunakan Alpha Cronbach (> 0.70)\n"
            ."- *Teknik Sampling*: Stratified random sampling\n\n"
            ."> Format kutipan wajib mengacu standar APA 7th Edition.\n\n"
            .'Gunakan kode referensi `REF-2026` untuk sitasi otomatis.';

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $markdownContent,
            'provider_name' => $provider->name,
            'model_used' => 'gpt-4o',
        ]);

        // 1. Blade View renders converted Markdown HTML
        $viewResponse = $this->get('/panel/ai-studio?tab=chat&session='.$session->uuid);
        $viewResponse->assertStatus(200);

        // Must contain ai-markdown-content container
        $viewResponse->assertSee('class="prose prose-xs dark:prose-invert max-w-none leading-relaxed ai-markdown-content"', false);
        // Heading rendered as <h2>
        $viewResponse->assertSee('<h2>Telaah Metodologi Ilmiah</h2>', false);
        // Bold and italic rendered
        $viewResponse->assertSee('<strong>Uji Validitas</strong>', false);
        $viewResponse->assertSee('<em>Teknik Sampling</em>', false);
        // Blockquote rendered
        $viewResponse->assertSee('<blockquote>', false);
        // Code tag rendered
        $viewResponse->assertSee('<code>REF-2026</code>', false);

        // 2. Chat Send API response includes formatted_content in assistant_message
        $apiResponse = $this->postJson('/panel/ai-studio/chat/send', [
            'provider_uuid' => $provider->uuid,
            'model' => 'gpt-4o',
            'message' => 'Jelaskan metode penelitian kuantitatif.',
            'session_uuid' => $session->uuid,
        ]);

        $apiResponse->assertStatus(200);
        $apiResponse->assertJsonStructure([
            'success',
            'assistant_message' => [
                'id',
                'role',
                'content',
                'formatted_content',
                'provider_name',
                'model_used',
            ],
        ]);
        $this->assertNotEmpty($apiResponse->json('assistant_message.formatted_content'));
        $this->assertStringContainsString('<', $apiResponse->json('assistant_message.formatted_content'));
    }

    /**
     * Black-box BB20: AI provider connections page paginates at 5 items per page when count exceeds 5.
     */
    public function test_black_box_ai_studio_providers_pagination_activates_when_count_exceeds_five(): void
    {
        $unique = 'PagProv_'.uniqid();
        for ($i = 1; $i <= 7; $i++) {
            AiProvider::create([
                'name' => "Batch Provider {$i} {$unique}",
                'provider' => 'openai',
                'models' => ['gpt-4o'],
                'is_active' => true,
            ]);
        }

        // 1. First Page (Page 1)
        $responsePage1 = $this->get('/panel/ai-studio?tab=connections');
        $responsePage1->assertStatus(200);

        // Assert pagination bar summary and page link
        $responsePage1->assertSee('Menampilkan', false);
        $responsePage1->assertSee('sampai <span class="font-bold text-ink">5</span>', false);
        $responsePage1->assertSee('</span> provider', false);
        $responsePage1->assertSee('id="providers-pagination-container"', false);
        $responsePage1->assertSee('page=2', false);
        $responsePage1->assertSee('tab=connections', false);

        // 2. Second Page (Page 2)
        $responsePage2 = $this->get('/panel/ai-studio?tab=connections&page=2');
        $responsePage2->assertStatus(200);
        $responsePage2->assertSee('Menampilkan <span class="font-bold text-ink">6</span>', false);
        $responsePage2->assertSee('tab=connections', false);
    }

    /**
     * Black-box BB21: AI provider connections page includes persistent multiple-choice script for pagination.
     */
    public function test_black_box_ai_studio_providers_renders_cross_page_selection_persistence_script(): void
    {
        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        // Check for sessionStorage key and persistence handler functions
        $response->assertSee('sp_selected_providers', false);
        $response->assertSee('sessionStorage', false);
        $response->assertSee('getStoredProviders', false);
        $response->assertSee('saveStoredProviders', false);
        $response->assertSee('clearStoredProviders', false);
    }

    /**
     * Black-box BB22: Chat model selector has searchable dropdown structure and conditional search visibility rule.
     */
    public function test_black_box_chat_model_selector_has_search_feature_and_conditional_rule(): void
    {
        $response = $this->get('/panel/ai-studio?tab=chat');
        $response->assertStatus(200);

        // Searchable model wrapper and triggers
        $response->assertSee('id="chat-model-searchable-wrapper"', false);
        $response->assertSee('id="chat-model-search-trigger"', false);
        $response->assertSee('id="chat-model-selected-text"', false);
        $response->assertSee('id="chat-model-dropdown"', false);
        $response->assertSee('id="chat-model-search-container"', false);
        $response->assertSee('id="chat-model-search-input"', false);
        $response->assertSee('id="chat-model-options-list"', false);
        $response->assertSee('id="chat-model-empty-result"', false);

        // JavaScript functions for model search and dropdown control
        $response->assertSee('toggleChatModelDropdown', false);
        $response->assertSee('selectChatModelOption', false);
        $response->assertSee('filterChatModelOptions', false);

        // Verify conditional search rule (models.length <= 2 hides search container)
        $response->assertSee('models.length <= 2', false);
        $response->assertSee("searchContainer.classList.add('hidden')", false);
        $response->assertSee("searchContainer.classList.remove('hidden')", false);
    }

    /**
     * Black-box BB23: AI Studio page has responsive layouts and zero emojis across components.
     */
    public function test_black_box_responsive_layout_and_zero_emojis_in_ai_studio(): void
    {
        $responseConn = $this->get('/panel/ai-studio?tab=connections');
        $responseConn->assertStatus(200);

        // Responsive grid and overflow classes on connections tab
        $responseConn->assertSee('class="provider-stats"', false);
        $responseConn->assertSee('overflow-x-auto', false);
        $responseConn->assertSee('fa-microchip', false);
        $responseConn->assertSee('fa-plug', false);
        $responseConn->assertSee('fa-comments', false);
        $responseConn->assertSee('fa-trash-can', false);

        $responseChat = $this->get('/panel/ai-studio?tab=chat');
        $responseChat->assertStatus(200);

        // Responsive grid and heights on chat tab
        $responseChat->assertSee('grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:flex', false);
        $responseChat->assertSee('chat-reader', false);
        $responseChat->assertSee('fa-paper-plane', false);
        $responseChat->assertSee('fa-arrows-rotate', false);

        // Verify zero emoji characters in rendered HTML
        $content = $responseChat->getContent();
        $hasEmoji = (bool) preg_match('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $content);
        $this->assertFalse($hasEmoji, 'Rendered chat page contains forbidden emoji characters.');
    }

    /**
     * Black-box BB24: Editor and panel views are responsive across mobile/tablet/desktop with zero emojis.
     */
    public function test_black_box_responsive_editor_and_zero_emojis_across_all_views(): void
    {
        $response = $this->get('/editor');
        $response->assertStatus(200);

        // Responsive drawer and backdrop elements in editor
        $response->assertSee('id="outline-backdrop"', false);
        $response->assertSee('id="wordcraft-backdrop"', false);
        $response->assertSee('id="outline-sidebar"', false);
        $response->assertSee('id="wordcraft-sidebar"', false);

        // Responsive CSS media query in editor
        $response->assertSee('@media screen and (max-width: 1024px)', false);

        // Responsive top navigation hamburger and dropdown menu in editor
        $response->assertSee('id="btn-top-hamburger"', false);
        $response->assertSee('id="top-hamburger-icon"', false);
        $response->assertSee('id="top-hamburger-draft-dot"', false);
        $response->assertSee('id="top-nav-dropdown"', false);
        $response->assertSee('id="dropdown-btn-restore-draft"', false);
        $response->assertSee('id="dropdown-doc-format"', false);
        $response->assertSee('id="dropdown-doc-status"', false);
        $response->assertSee('id="dropdown-btn-toggle-ai"', false);
        $response->assertSee('id="dropdown-btn-toggle-outline"', false);
        $response->assertSee('id="dropdown-theme-toggle-btn"', false);
        $response->assertSee('aria-controls="top-nav-dropdown"', false);

        // Responsive ribbon and status-bar utilities
        $response->assertSee('overflow-x-auto no-scrollbar', false);

        // Check zero emojis in rendered editor view
        $content = $response->getContent();
        $hasEmoji = (bool) preg_match('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $content);
        $this->assertFalse($hasEmoji, 'Rendered editor page contains forbidden emoji characters.');

        // Also verify personalize view is responsive and has zero emojis
        $responsePers = $this->get('/panel/ai-studio/personalize');
        $responsePers->assertStatus(200);
        $persContent = $responsePers->getContent();
        $persHasEmoji = (bool) preg_match('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $persContent);
        $this->assertFalse($persHasEmoji, 'Rendered personalize page contains forbidden emoji characters.');

        // Also verify landing page is responsive with mobile navigation drawer and zero emojis
        $responseLanding = $this->get('/');
        $responseLanding->assertStatus(200);
        $responseLanding->assertSee('id="mobile-menu-toggle"', false);
        $responseLanding->assertSee('id="mobile-nav-menu"', false);
        $landingContent = $responseLanding->getContent();
        $landingHasEmoji = (bool) preg_match('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $landingContent);
        $this->assertFalse($landingHasEmoji, 'Rendered landing page contains forbidden emoji characters.');
    }

    /**
     * Black-box BB29: POST /panel/ai-studio/providers/fetch-models dynamically probes and returns available models.
     */
    public function test_black_box_auto_fetch_models_endpoint_success(): void
    {
        Http::fake([
            'http://localhost:20128/v1/models' => Http::response([
                'object' => 'list',
                'data' => [
                    ['id' => 'orchestration', 'object' => 'model'],
                    ['id' => 'kantong_pelajar', 'object' => 'model'],
                    ['id' => 'openai/gpt-5.4', 'object' => 'model'],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/panel/ai-studio/providers/fetch-models', [
            'provider' => 'custom',
            'base_url' => 'http://localhost:20128',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'models' => ['orchestration', 'kantong_pelajar', 'openai/gpt-5.4'],
            'default_model' => 'orchestration',
            'effective_base_url' => 'http://localhost:20128/v1',
        ]);
    }

    /**
     * Black-box BB30: Creating a provider with base_url and empty models automatically reads and stores remote models.
     */
    public function test_black_box_store_provider_auto_detects_models_from_base_url(): void
    {
        Http::fake([
            'http://custom-proxy.local/v1/models' => Http::response([
                'object' => 'list',
                'data' => [
                    ['id' => 'model-reasoner-1'],
                    ['id' => 'model-worker-1'],
                ],
            ], 200),
        ]);

        $uniqueName = 'Auto Detect Provider '.uniqid();
        $response = $this->postJson('/panel/ai-studio/providers', [
            'name' => $uniqueName,
            'provider' => 'custom',
            'base_url' => 'http://custom-proxy.local',
            // models is omitted to trigger auto-detection
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $provider = AiProvider::where('name', $uniqueName)->first();
        $this->assertNotNull($provider);
        $this->assertEquals(['model-reasoner-1', 'model-worker-1'], $provider->models);
        $this->assertEquals('model-reasoner-1', $provider->default_model);
        $this->assertEquals('model-reasoner-1', $provider->frontier_model);
        $this->assertEquals('model-worker-1', $provider->worker_model);
        $this->assertEquals('http://custom-proxy.local/v1', $provider->base_url);
        $this->assertEquals('connected', $provider->status);
    }

    /**
     * Black-box BB31: Modal in AI Studio renders automatic model detection button and feedback container.
     */
    public function test_black_box_modal_renders_auto_detect_models_action_block(): void
    {
        $response = $this->get('/panel/ai-studio?tab=connections');
        $response->assertStatus(200);

        $response->assertSee('id="btn-auto-fetch-models"', false);
        $response->assertSee('id="fetch-models-feedback"', false);
        $response->assertSee('autoFetchProviderModels()', false);
        $response->assertSee('Deteksi Model Otomatis', false);
    }

    /**
     * Black-box BB32: Test connection on provider automatically populates models and updates base_url.
     */
    public function test_black_box_test_connection_populates_models_and_updates_base_url(): void
    {
        Http::fake([
            'http://localhost:20128/v1/models' => Http::response([
                'object' => 'list',
                'data' => [
                    ['id' => 'detected-frontier-m1'],
                    ['id' => 'detected-worker-m2'],
                ],
            ], 200),
        ]);

        $provider = AiProvider::create([
            'name' => 'Auto Populate Provider '.uniqid(),
            'provider' => 'custom',
            'base_url' => 'http://localhost:20128',
            'models' => [],
        ]);

        $response = $this->postJson("/panel/ai-studio/providers/{$provider->uuid}/test");
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'models_count' => 2,
            'models' => ['detected-frontier-m1', 'detected-worker-m2'],
        ]);

        $provider->refresh();
        $this->assertEquals(['detected-frontier-m1', 'detected-worker-m2'], $provider->models);
        $this->assertEquals('detected-frontier-m1', $provider->default_model);
        $this->assertEquals('detected-frontier-m1', $provider->frontier_model);
        $this->assertEquals('detected-worker-m2', $provider->worker_model);
        $this->assertEquals('http://localhost:20128/v1', $provider->base_url);
        $this->assertEquals('connected', $provider->status);
    }

    /**
     * Black-box BB33: Chat completion with OpenAI-compatible router returning SSE/DONE yields non-empty response.
     */
    public function test_black_box_chat_completion_with_sse_router_returns_non_empty_response(): void
    {
        $rawWithDone = '{"id":"router-abc","choices":[{"message":{"content":"\n\nHalo! Ada yang bisa saya bantu terkait riset Anda?"}}],"usage":{"total_tokens":420}}data: [DONE]';

        Http::fake([
            'http://router.local/v1/chat/completions' => Http::response($rawWithDone, 200, [
                'Content-Type' => 'text/event-stream',
            ]),
        ]);

        $provider = AiProvider::create([
            'name' => 'Router Test Provider '.uniqid(),
            'provider' => 'custom',
            'base_url' => 'http://router.local/v1',
            'api_key' => 'live-test-router-key',
            'models' => ['custom-reasoner-v1'],
            'default_model' => 'custom-reasoner-v1',
            'is_active' => true,
        ]);

        $payload = [
            'provider_uuid' => $provider->uuid,
            'model' => 'custom-reasoner-v1',
            'message' => 'halo',
        ];

        $response = $this->postJson('/panel/ai-studio/chat/send', $payload);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $data = $response->json();
        $this->assertNotEmpty($data['assistant_message']['content']);
        $this->assertEquals('Halo! Ada yang bisa saya bantu terkait riset Anda?', $data['assistant_message']['content']);
        $this->assertNotEmpty($data['assistant_message']['formatted_content']);

        // Verify stored in DB
        $storedMsg = AiChatMessage::where('role', 'assistant')->latest('id')->first();
        $this->assertNotNull($storedMsg);
        $this->assertEquals('Halo! Ada yang bisa saya bantu terkait riset Anda?', $storedMsg->content);
        $this->assertNotEquals('', $storedMsg->content);
    }

    /**
     * Black-box BB34: Chat message never saves empty assistant response if live response is blank.
     */
    public function test_black_box_chat_message_never_saves_empty_assistant_response(): void
    {
        // Provider returns blank content
        Http::fake([
            'http://blank-reply.local/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => '']],
                ],
            ], 200),
        ]);

        $provider = AiProvider::create([
            'name' => 'Blank Live Provider '.uniqid(),
            'provider' => 'custom',
            'base_url' => 'http://blank-reply.local/v1',
            'api_key' => 'live-test-blank-key',
            'models' => ['model-silent'],
            'default_model' => 'model-silent',
            'is_active' => true,
        ]);

        $payload = [
            'provider_uuid' => $provider->uuid,
            'model' => 'model-silent',
            'message' => 'Tolong buatkan hipotesis penelitian',
        ];

        $response = $this->postJson('/panel/ai-studio/chat/send', $payload);
        $response->assertStatus(502)->assertJson(['success' => false]);
        $this->assertFalse(AiChatMessage::where('role', 'assistant')->exists());
    }

    /**
     * Black-box BB35: Multi-turn chat maintains strict chronological context and answers the latest user prompt.
     */
    public function test_black_box_multi_turn_chat_answers_latest_question_in_context(): void
    {
        $provider = AiProvider::create([
            'name' => 'Context Demo Provider '.uniqid(),
            'provider' => 'openai',
            'api_key' => 'sk-test-demo',
            'models' => ['gpt-4o'],
            'default_model' => 'gpt-4o',
            'is_active' => true,
        ]);

        // Turn 1: Ask about hypothesis
        $res1 = $this->postJson('/panel/ai-studio/chat/send', [
            'provider_uuid' => $provider->uuid,
            'model' => 'gpt-4o',
            'message' => 'Tolong buatkan hipotesis penelitian',
        ]);
        $res1->assertStatus(200);
        $data1 = $res1->json();
        $sessionUuid = $data1['session_uuid'];
        $this->assertNotEmpty($sessionUuid);
        $this->assertStringContainsString('hipotesis', strtolower($data1['assistant_message']['content']));

        // Turn 2: Ask about scientific publication
        $res2 = $this->postJson('/panel/ai-studio/chat/send', [
            'provider_uuid' => $provider->uuid,
            'model' => 'gpt-4o',
            'session_uuid' => $sessionUuid,
            'message' => 'bagaimana cara kamu membantu saya dalam pembuatan publikasi ilmiah',
        ]);
        $res2->assertStatus(200);
        $data2 = $res2->json();

        // Must answer publication, NOT repeat old hypothesis answer
        $content2 = strtolower($data2['assistant_message']['content']);
        $this->assertStringContainsString('publikasi ilmiah', $content2);
        $this->assertStringNotContainsString('merespons pertanyaan anda: "tolong buatkan hipotesis penelitian"', $content2);
    }
}
