<?php

namespace App\Http\Controllers;

use App\Services\AiUsageMode;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiProvider;
use App\Services\AiStudioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AiStudioController extends Controller
{
    public function __construct(
        public AiStudioService $aiStudioService
    ) {}

    /**
     * Display the AI Studio main page (Connection & Chat tabs).
     */
    public function index(Request $request): View
    {
        $this->aiStudioService->ensureDefaultProvidersExist();

        $activeTab = $request->query('tab', 'connections');
        if (! in_array($activeTab, ['connections', 'chat'], true)) {
            $activeTab = 'connections';
        }

        $providers = AiProvider::latest('id')->paginate(5)->withQueryString();
        $activeProviders = AiProvider::active()->latest('id')->get();
        $presets = $this->aiStudioService->getProviderPresets();

        // Get or initialize active chat session
        $chatSession = null;
        if ($request->filled('session')) {
            $chatSession = AiChatSession::with('messages')
                ->where('uuid', $request->query('session'))
                ->first();
        }

        if (! $chatSession && ! $request->boolean('new')) {
            $chatSession = AiChatSession::with('messages')->latest('id')->first();
        }

        if (! $chatSession && ! $request->boolean('new') && $activeProviders->isNotEmpty()) {
            $defaultProvider = $activeProviders->first();
            $chatSession = AiChatSession::create([
                'uuid' => (string) Str::uuid(),
                'title' => 'Obrolan AI Riset',
                'ai_provider_id' => $defaultProvider->id,
                'model' => $defaultProvider->default_model,
                'system_prompt' => 'Anda adalah asisten kecerdasan buatan terpercaya untuk riset akademik dan penulisan karya ilmiah.',
            ]);
            $chatSession->load('messages');
        }

        return view('panel.ai-studio.index', [
            'activeTab' => $activeTab,
            'providers' => $providers,
            'activeProviders' => $activeProviders,
            'connectionCounts' => $activeProviders->countBy(fn (AiProvider $provider) => $provider->connectionState()),
            'presets' => $presets,
            'chatSession' => $chatSession,
        ]);
    }

    /**
     * Dedicated direct route for AI Studio Connection tab.
     */
    public function connections(): RedirectResponse
    {
        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections']);
    }

    /**
     * Dedicated direct route for AI Studio Chat tab.
     */
    public function chatView(): RedirectResponse
    {
        return redirect()->route('panel.ai-studio.index', ['tab' => 'chat']);
    }

    /**
     * Get identifiers and names of all providers for selection.
     */
    public function allProviderUuids(): JsonResponse
    {
        return response()->json([
            'providers' => AiProvider::latest('id')->get(['uuid', 'name']),
        ]);
    }

    /**
     * Get JSON list of active providers and their available models.
     */
    public function getProvidersJson(): JsonResponse
    {
        $providers = AiProvider::active()->latest()->get()->map(function (AiProvider $provider) {
            return [
                'id' => $provider->id,
                'uuid' => $provider->uuid,
                'name' => $provider->name,
                'provider' => $provider->provider,
                'provider_label' => $provider->provider_label,
                'models' => $provider->models ?? [],
                'default_model' => $provider->default_model,
                'badge_color' => $provider->badge_color,
                'status' => $provider->status,
            ];
        });

        return response()->json([
            'success' => true,
            'providers' => $providers,
        ]);
    }

    /**
     * Store a newly created AI Provider.
     */
    public function storeProvider(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:50'],
            'base_url' => ['nullable', 'string', 'max:500'],
            'api_key' => ['nullable', 'string', 'max:1000'],
            'models' => ['nullable'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $modelsList = ! empty($validated['models']) ? $this->parseModelsInput($validated['models']) : [];
        $baseUrl = ! empty($validated['base_url']) ? trim($validated['base_url']) : null;
        $driver = trim($validated['provider']);
        $apiKey = ! empty($validated['api_key']) ? trim($validated['api_key']) : null;

        // Auto-fetch models if omitted or empty and base_url is present
        if (empty($modelsList) && ! empty($baseUrl)) {
            $fetchResult = $this->aiStudioService->fetchModels($driver, $baseUrl, $apiKey);
            if ($fetchResult['success'] && ! empty($fetchResult['models'])) {
                $modelsList = $fetchResult['models'];
                if (! empty($fetchResult['effective_base_url'])) {
                    $baseUrl = $fetchResult['effective_base_url'];
                }
            }
        }

        $defaultModel = $validated['default_model'] ?? ($modelsList[0] ?? null);
        if ($defaultModel && ! in_array($defaultModel, $modelsList, true)) {
            $defaultModel = $modelsList[0] ?? null;
        }

        $frontierModel = $defaultModel;
        $workerModel = count($modelsList) > 1 ? $modelsList[1] : $defaultModel;

        $provider = AiProvider::create([
            'uuid' => (string) Str::uuid(),
            'name' => trim($validated['name']),
            'provider' => $driver,
            'base_url' => $baseUrl,
            'api_key' => $apiKey,
            'models' => $modelsList,
            'default_model' => $defaultModel,
            'frontier_model' => $frontierModel,
            'worker_model' => $workerModel,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
            'status' => ! empty($modelsList) ? 'connected' : 'ready',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Provider AI '{$provider->name}' berhasil ditambahkan.",
                'provider' => $provider,
            ]);
        }

        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections'])
            ->with('status', "Provider AI '{$provider->name}' berhasil ditambahkan ke daftar koneksi.");
    }

    /**
     * Update an existing AI Provider.
     */
    public function updateProvider(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:50'],
            'base_url' => ['nullable', 'string', 'max:500'],
            'api_key' => ['nullable', 'string', 'max:1000'],
            'models' => ['nullable'],
            'default_model' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $modelsList = isset($validated['models']) ? $this->parseModelsInput($validated['models']) : ($provider->models ?? []);
        $baseUrl = ! empty($validated['base_url']) ? trim($validated['base_url']) : null;
        $driver = trim($validated['provider']);
        $apiKey = $request->filled('api_key') ? trim($request->input('api_key')) : (string) $provider->api_key;

        if (empty($modelsList) && ! empty($baseUrl)) {
            $fetchResult = $this->aiStudioService->fetchModels($driver, $baseUrl, $apiKey);
            if ($fetchResult['success'] && ! empty($fetchResult['models'])) {
                $modelsList = $fetchResult['models'];
                if (! empty($fetchResult['effective_base_url'])) {
                    $baseUrl = $fetchResult['effective_base_url'];
                }
            }
        }

        $defaultModel = $validated['default_model'] ?? ($modelsList[0] ?? null);
        if ($defaultModel && ! in_array($defaultModel, $modelsList, true)) {
            $defaultModel = $modelsList[0] ?? null;
        }

        $updateData = [
            'name' => trim($validated['name']),
            'provider' => $driver,
            'base_url' => $baseUrl,
            'models' => $modelsList,
            'default_model' => $defaultModel,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ];

        // Only update API key if supplied
        if ($request->filled('api_key')) {
            $updateData['api_key'] = trim($request->input('api_key'));
        }

        $provider->fill($updateData);
        if ($provider->isDirty(['provider', 'base_url', 'api_key', 'default_model'])) {
            $provider->last_tested_at = null;
            $provider->status = 'ready';
        }
        $provider->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Provider '{$provider->name}' berhasil diperbarui.",
                'provider' => $provider,
            ]);
        }

        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections'])
            ->with('status', "Provider '{$provider->name}' berhasil diperbarui.");
    }

    /**
     * Delete an AI Provider.
     */
    public function destroyProvider(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();
        $name = $provider->name;
        $provider->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Provider '{$name}' telah dihapus dari sistem.",
            ]);
        }

        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections'])
            ->with('status', "Provider '{$name}' telah dihapus dari sistem.");
    }

    /**
     * Bulk delete multiple selected AI Providers.
     */
    public function bulkDestroyProviders(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['required', 'string'],
        ]);

        $uuids = $request->input('uuids', []);
        $providers = AiProvider::whereIn('uuid', $uuids)->get();

        if ($providers->isEmpty()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada provider valid yang dipilih untuk dihapus.',
                ], 422);
            }

            return back()->with('error', 'Tidak ada provider valid yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        foreach ($providers as $provider) {
            $provider->delete();
            $deletedCount++;
        }

        $msg = "{$deletedCount} provider AI berhasil dihapus.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'count' => $deletedCount,
            ]);
        }

        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections'])
            ->with('status', $msg);
    }

    /**
     * Test connection to an AI Provider.
     */
    public function testProvider(string $uuid): JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();
        $result = $this->aiStudioService->testConnection($provider);

        return response()->json($result + [
            'tested_at' => $provider->last_tested_at?->toISOString(),
            'connection_counts' => AiProvider::active()->get()->countBy(fn (AiProvider $active) => $active->connectionState()),
        ]);
    }

    /**
     * Toggle active status of an AI Provider.
     */
    public function toggleProvider(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();
        $provider->is_active = ! $provider->is_active;
        $provider->save();

        $statusText = $provider->is_active ? 'diaktifkan' : 'dinonaktifkan';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $provider->is_active,
                'message' => "Provider '{$provider->name}' berhasil {$statusText}.",
            ]);
        }

        return redirect()->route('panel.ai-studio.index', ['tab' => 'connections'])
            ->with('status', "Provider '{$provider->name}' berhasil {$statusText}.");
    }

    /**
     * Send a message in AI Studio Chat using the selected connected provider and model.
     */
    public function sendChatMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_uuid' => ['required', 'string'],
            'model' => ['required', 'string'],
            'message' => ['required', 'string', 'max:8000'],
            'system_prompt' => ['nullable', 'string', 'max:2000'],
            'session_uuid' => ['nullable', 'string'],
        ]);

        $provider = AiProvider::where('uuid', $validated['provider_uuid'])->first();
        if (! $provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider AI yang dipilih tidak ditemukan.',
            ], 404);
        }

        if (! $provider->is_active) {
            return response()->json([
                'success' => false,
                'message' => "Provider '{$provider->name}' saat ini non-aktif. Silakan aktifkan terlebih dahulu di tabel koneksi.",
            ], 422);
        }

        AiUsageMode::check($provider, $validated['model']);

        // Validate model belongs to provider
        $allowedModels = $provider->models ?? [];
        if (! empty($allowedModels) && ! in_array($validated['model'], $allowedModels, true)) {
            // Append model if custom
            $allowedModels[] = $validated['model'];
            $provider->models = $allowedModels;
            $provider->save();
        }

        // Find or create session
        $session = null;
        if (! empty($validated['session_uuid'])) {
            $session = AiChatSession::where('uuid', $validated['session_uuid'])->first();
        }

        if (! $session) {
            $session = AiChatSession::create([
                'uuid' => (string) Str::uuid(),
                'title' => Str::limit(trim($validated['message']), 40, '...'),
                'ai_provider_id' => $provider->id,
                'model' => $validated['model'],
                'system_prompt' => $validated['system_prompt'] ?? null,
            ]);
        } else {
            $session->update([
                'ai_provider_id' => $provider->id,
                'model' => $validated['model'],
            ]);
        }

        // Store user message
        $userMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => trim($validated['message']),
            'provider_name' => $provider->name,
            'model_used' => $validated['model'],
        ]);

        // Build messages array (last 10 messages in strictly chronological order ending with latest user message)
        $recentMessages = $session->messages()->reorder('id', 'desc')->take(10)->get()->reverse()->values();
        $messagesPayload = [];
        foreach ($recentMessages as $msg) {
            $messagesPayload[] = [
                'role' => $msg->role,
                'content' => $msg->content,
            ];
        }

        // Execute chat via AI Studio Service
        $response = $this->aiStudioService->chat(
            $provider,
            $validated['model'],
            $messagesPayload,
            $validated['system_prompt'] ?? $session->system_prompt
        );

        if (! $response['success']) {
            return response()->json($response, 502);
        }
        $replyContent = $response['content'];

        // Record the allocation at reply time, even if the provider is reconfigured later.
        $model = $response['model'] ?? $validated['model'];
        $roles = array_keys(array_filter([
            'Frontier' => $provider->active_frontier_model,
            'Worker' => $provider->active_worker_model,
        ], fn ($configured) => $configured === $model));

        $assistantMsg = AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $replyContent,
            'provider_name' => $provider->name,
            'model_used' => $model,
            'generation_mode' => ! empty($response['demo']) ? 'Demo' : 'Live',
            'model_role' => implode(' / ', $roles) ?: 'Manual',
            'tokens_used' => $response['tokens_used'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'session_uuid' => $session->uuid,
            'user_message' => [
                'id' => $userMsg->id,
                'role' => $userMsg->role,
                'content' => $userMsg->content,
                'created_at' => $userMsg->created_at->toISOString(),
            ],
            'assistant_message' => [
                'id' => $assistantMsg->id,
                'role' => $assistantMsg->role,
                'content' => $assistantMsg->content,
                'formatted_content' => Str::markdown($assistantMsg->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                'provider_name' => $provider->name,
                'model_used' => $model,
                'reply_context' => $assistantMsg->reply_context,
                'tokens_used' => $response['tokens_used'] ?? null,
                'created_at' => $assistantMsg->created_at->toISOString(),
            ],
        ]);
    }

    /**
     * Clear current chat session messages or create a fresh one.
     */
    public function clearChatSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_uuid' => ['nullable', 'string'],
        ]);

        if (! empty($validated['session_uuid'])) {
            $session = AiChatSession::where('uuid', $validated['session_uuid'])->first();
            if ($session) {
                $session->messages()->delete();
                $session->delete();
            }
        }

        // Create fresh session
        $firstActive = AiProvider::active()->first();
        $newSession = AiChatSession::create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Obrolan AI Riset Baru',
            'ai_provider_id' => $firstActive?->id,
            'model' => $firstActive?->default_model,
        ]);

        return response()->json([
            'success' => true,
            'session_uuid' => $newSession->uuid,
            'message' => 'Sesi obrolan baru telah dimulai.',
        ]);
    }

    /**
     * Display the AI Provider Personalize page (Transparency & Model Roles: Frontier vs Worker).
     */
    public function personalize(Request $request): View
    {
        $this->aiStudioService->ensureDefaultProvidersExist();

        $providers = AiProvider::active()->latest()->get();
        $selectedProvider = null;

        if ($request->filled('provider')) {
            $selectedProvider = $providers->firstWhere('uuid', $request->query('provider'));
        }

        if (! $selectedProvider) {
            $selectedProvider = $providers->first();
        }

        $divisionOfLabor = [
            'frontier' => [
                'role' => 'Frontier Model',
                'title' => 'Penalaran & Analisis Mendalam (High Reasoning)',
                'badge' => 'Tugas Penalaran',
                'badge_color' => 'bg-purple-100 text-purple-700 dark:bg-purple-950/70 dark:text-purple-300 border-purple-200 dark:border-purple-800',
                'icon' => 'fa-solid fa-brain',
                'summary' => 'Didedikasikan untuk tugas kognitif bernalar tinggi, sintesis argumentasi ilmiah, orkestrasi bab dokumen, dan analisis hipotesis.',
                'hyperparameters' => [
                    'temperature' => '0.2 - 0.3 (Stabilitas Penalaran Tinggi)',
                    'top_p' => '0.90 (Kosa Kata Ilmiah Kaya)',
                    'max_tokens' => '8.192 Tokens (Tuntas & Mendalam)',
                    'context_window' => '128K - 2M Tokens (Long Document Context)',
                    'reasoning_mode' => 'Chain-of-Thought (CoT) Aktif',
                ],
                'tasks' => [
                    [
                        'name' => 'Brainstorming Ide & Kerangka Bab',
                        'desc' => 'Merancang struktur naskah, memetakan pertanyaan riset, dan merumuskan kerangka teori.',
                        'complexity' => 'Tinggi (Kompleks)',
                    ],
                    [
                        'name' => 'Elaborasi & Analisis Konseptual',
                        'desc' => 'Memperdalam pembahasan analitis dan memperluas narasi bab dengan perspektif kritis.',
                        'complexity' => 'Tinggi (Kompleks)',
                    ],
                    [
                        'name' => 'Sintesis Literatur Multidisiplin',
                        'desc' => 'Menghubungkan teori-teori relevan dan membangun jembatan antar argumen akademik.',
                        'complexity' => 'Tinggi (Kompleks)',
                    ],
                    [
                        'name' => 'Peer Review & Evaluasi Naskah',
                        'desc' => 'Menilai koherensi paragraf, mengidentifikasi bias, dan memberikan kritik metodologis.',
                        'complexity' => 'Tinggi (Kompleks)',
                    ],
                ],
            ],
            'worker' => [
                'role' => 'Worker Model',
                'title' => 'Kecepatan & Presisi Eksekusi (High Speed & Precision)',
                'badge' => 'Tugas Cepat',
                'badge_color' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                'icon' => 'fa-solid fa-bolt-lightning',
                'summary' => 'Didedikasikan untuk tugas mikro berkecepatan tinggi, penyelarasan format tata bahasa baku PUEBI, dan penataan sitasi instan.',
                'hyperparameters' => [
                    'temperature' => '0.0 - 0.1 (Deterministik Absolut)',
                    'top_p' => '0.75 (Fokus Leksikal Presisi)',
                    'max_tokens' => '2.048 Tokens (Hemat & Efisien)',
                    'context_window' => '32K - 128K Tokens (Fast Buffer)',
                    'latency_target' => 'Sub-Detik (< 1 Detik / < 800ms)',
                ],
                'tasks' => [
                    [
                        'name' => 'Koreksi Ejaan & PUEBI (Gramatika)',
                        'desc' => 'Memperbaiki kata non-baku, tipo, tanda baca, dan konsistensi leksikal secara cepat.',
                        'complexity' => 'Cepat & Presisi',
                    ],
                    [
                        'name' => 'Format Sitasi APA 7th & IEEE',
                        'desc' => 'Menyusun daftar pustaka dan sitasi dalam teks sesuai standar publikasi internasional.',
                        'complexity' => 'Cepat & Presisi',
                    ],
                    [
                        'name' => 'Parafrase Nada & Ringkasan Singkat',
                        'desc' => 'Menyajikan pemadatan paragraf satu kalimat dan transformasi nada formal/akademik.',
                        'complexity' => 'Cepat & Presisi',
                    ],
                    [
                        'name' => 'Generasi Daftar Isi & Metadata Bab',
                        'desc' => 'Mengekstraksi penomoran bab dan running header tanpa overhead token berlebih.',
                        'complexity' => 'Cepat & Presisi',
                    ],
                ],
            ],
        ];

        $transparencyMatrix = [
            [
                'id' => 'brainstorming',
                'name' => 'Brainstorming Ide & Kerangka Bab',
                'icon' => 'fa-solid fa-lightbulb text-purple-500',
                'role' => 'Frontier Model',
                'role_type' => 'frontier',
                'model_key' => 'frontier',
                'allocation_characteristics' => 'Penalaran Tinggi, Konteks Luas',
                'transparency_reason' => 'Menghindari halusinasi pada perumusan metodologi',
                'temperature' => '0.3',
                'top_p' => '0.90',
                'max_tokens' => '4.096',
                'latency_target' => '2-5 detik',
                'prompt_blueprint' => "Sebagai konsultan metodologi penelitian ilmiah senior, rancang kerangka naskah komprehensif untuk topik: '{{topic}}'. Uraikan: (1) Latar belakang empiris dan research gap, (2) Pertanyaan penelitian utama, (3) Hipotesis teoritis teruji, (4) Pendekatan metodologi valid beserta pencegahan bias.",
                'sample_input' => 'Kembangkan kerangka bab 1 untuk penelitian pengaruh komputasi kuantum terhadap keamanan kriptografi pasca-kuantum.',
                'sample_output' => '1. Latar Belakang & Urgensi: Kerentanan algoritma RSA/ECC terhadap algoritma Shor... 2. Rumusan Masalah: Bagaimana efektivitas Lattice-based cryptography?... 3. Kerangka Teori: Standar NIST PQC...',
            ],
            [
                'id' => 'elaborate',
                'name' => 'Elaborasi Argumen & Pembahasan',
                'icon' => 'fa-solid fa-pen-nib text-purple-500',
                'role' => 'Frontier Model',
                'role_type' => 'frontier',
                'model_key' => 'frontier',
                'allocation_characteristics' => 'Sintesis Kritis, Koherensi Bab',
                'transparency_reason' => 'Memerlukan penalaran logika akademik antar bab',
                'temperature' => '0.25',
                'top_p' => '0.90',
                'max_tokens' => '8.192',
                'latency_target' => '3-7 detik',
                'prompt_blueprint' => "Perdalam dan elaborasi argumentasi ilmiah pada naskah berikut: '{{selection}}'. Hubungkan proposisi dengan kerangka konseptual yang relevan, perjelas logika deduktif/induktif antar paragraf, diskusikan bukti penguat empiris, dan sertakan analisis counter-arguments.",
                'sample_input' => 'Implementasi model agen cerdas berbasis LLM secara signifikan menekan waktu pembuatan draf awal naskah ilmiah.',
                'sample_output' => 'Pernyataan ini mencerminkan transisi paradigma dari otomasi parsial menuju augmentasi kognitif. Berdasarkan temuan empiris, reduksi waktu hingga 68% dicapai bukan melalui pemangkasan telaah kritis melainkan akselerasi sintesis awal...',
            ],
            [
                'id' => 'grammar',
                'name' => 'Koreksi Ejaan & PUEBI / Gramatika',
                'icon' => 'fa-solid fa-screwdriver-wrench text-emerald-500',
                'role' => 'Worker Model',
                'role_type' => 'worker',
                'model_key' => 'worker',
                'allocation_characteristics' => 'Latensi Instan (< 1s), Presisi Aturan',
                'transparency_reason' => 'Tugas leksikal deterministik hemat komputasi',
                'temperature' => '0.0',
                'top_p' => '0.70',
                'max_tokens' => '2.048',
                'latency_target' => '< 800 ms',
                'prompt_blueprint' => "Periksa dan koreksi teks masukan berikut secara deterministik sesuai standar PUEBI dan KBBI Edisi VI: '{{text}}'. Perbaiki kata non-baku, tipo, kesalahan partikel/tanda hubung, dan tanda baca. Kembalikan langsung teks yang sudah dibetulkan tanpa kalimat pembuka atau penutup.",
                'sample_input' => 'analisa ini membuktikan sistim yang di kembangkan sangat efektip dan meminimalisir jadual terlambat.',
                'sample_output' => 'Analisis ini membuktikan sistem yang dikembangkan sangat efektif dan meminimalkan jadwal yang terlambat.',
            ],
            [
                'id' => 'citation',
                'name' => 'Format Sitasi & Daftar Pustaka',
                'icon' => 'fa-solid fa-quote-right text-emerald-500',
                'role' => 'Worker Model',
                'role_type' => 'worker',
                'model_key' => 'worker',
                'allocation_characteristics' => 'Format String & Regex Templating',
                'transparency_reason' => 'Penataan APA/IEEE tidak membutuhkan parameter besar',
                'temperature' => '0.05',
                'top_p' => '0.75',
                'max_tokens' => '1.024',
                'latency_target' => '< 600 ms',
                'prompt_blueprint' => "Format data referensi berikut menjadi entri sitasi akademik baku standar {{style: APA 7th|IEEE}}: '{{reference_data}}'. Tata urutan nama belakang penulis, inisial, tahun, judul miring, nama terbitan berkala, volume, nomor, halaman, dan identifikasi DOI secara konsisten.",
                'sample_input' => 'John Doe and Jane Smith 2024 AI in Research Journal of Science vol 12 issue 3 pp 45-60 doi:10.1234/js.2024.01',
                'sample_output' => 'Doe, J., & Smith, J. (2024). AI in Research. Journal of Science, 12(3), 45–60. https://doi.org/10.1234/js.2024.01',
            ],
            [
                'id' => 'summarize',
                'name' => 'Ringkasan Eksekutif & Parafrase Cepat',
                'icon' => 'fa-solid fa-file-pen text-emerald-500',
                'role' => 'Worker Model',
                'role_type' => 'worker',
                'model_key' => 'worker',
                'allocation_characteristics' => 'Throughput Tinggi, Biaya Rendah',
                'transparency_reason' => 'Memberikan respons cepat saat pengguna mengedit teks',
                'temperature' => '0.2',
                'top_p' => '0.80',
                'max_tokens' => '1.536',
                'latency_target' => '< 1.2 detik',
                'prompt_blueprint' => "Ringkas teks berikut menjadi intisari eksekutif dalam {{sentence_count}} kalimat lugas bergaya formal: '{{context}}'. Ambil poin esensial, fakta angka, dan kesimpulan utama tanpa menambahkan spekulasi baru.",
                'sample_input' => 'Penelitian ini melibatkan 500 responden selama periode enam bulan dari Januari hingga Juni 2026...',
                'sample_output' => 'Studi terhadap 500 responden selama semester pertama 2026 menyimpulkan adanya kenaikan produktivitas sebesar 34% berkat pemanfaatan sistem kecerdasan terdistribusi.',
            ],
        ];

        foreach ($transparencyMatrix as &$row) {
            $defaultBlueprint = $row['prompt_blueprint'];
            $row['default_blueprint'] = $defaultBlueprint;
            if ($selectedProvider) {
                $customBlueprint = $selectedProvider->getBlueprintPrompt($row['id']);
                if ($customBlueprint !== null) {
                    $row['prompt_blueprint'] = $customBlueprint;
                    $row['is_customized'] = true;
                } else {
                    $row['is_customized'] = false;
                }
            } else {
                $row['is_customized'] = false;
            }
        }
        unset($row);

        return view('panel.ai-studio.personalize', [
            'providers' => $providers,
            'selectedProvider' => $selectedProvider,
            'divisionOfLabor' => $divisionOfLabor,
            'transparencyMatrix' => $transparencyMatrix,
        ]);
    }

    /**
     * Save personalized Frontier and Worker model configuration.
     */
    public function savePersonalize(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'provider_uuid' => ['required', 'string', 'exists:ai_providers,uuid'],
            'frontier_model' => ['required', 'string', 'max:100'],
            'worker_model' => ['required', 'string', 'max:100'],
            'frontier_system_prompt' => ['nullable', 'string'],
            'worker_system_prompt' => ['nullable', 'string'],
        ]);

        $provider = AiProvider::where('uuid', $validated['provider_uuid'])->firstOrFail();

        $updateData = [
            'frontier_model' => $validated['frontier_model'],
            'worker_model' => $validated['worker_model'],
        ];

        if ($request->has('frontier_system_prompt')) {
            $updateData['frontier_system_prompt'] = $validated['frontier_system_prompt'];
        }

        if ($request->has('worker_system_prompt')) {
            $updateData['worker_system_prompt'] = $validated['worker_system_prompt'];
        }

        $provider->update($updateData);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Konfigurasi personalisasi Frontier dan Worker model berhasil disimpan.',
                'provider' => [
                    'uuid' => $provider->uuid,
                    'name' => $provider->name,
                    'frontier_model' => $provider->frontier_model,
                    'worker_model' => $provider->worker_model,
                    'frontier_system_prompt' => $provider->active_frontier_system_prompt,
                    'worker_system_prompt' => $provider->active_worker_system_prompt,
                ],
            ]);
        }

        return redirect()->route('panel.ai-studio.personalize', ['provider' => $provider->uuid])
            ->with('success', 'Personalisasi model untuk '.$provider->name.' berhasil diperbarui!');
    }

    /**
     * Update or reset a workflow's blueprint prompt for a provider.
     */
    public function saveBlueprintPrompt(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_uuid' => ['required', 'string', 'exists:ai_providers,uuid'],
            'flow_id' => ['required', 'string', 'in:brainstorming,elaborate,grammar,citation,summarize'],
            'prompt_blueprint' => ['nullable', 'string', 'max:5000'],
            'action' => ['nullable', 'string', 'in:save,reset'],
        ]);

        $provider = AiProvider::where('uuid', $validated['provider_uuid'])->firstOrFail();
        $flowId = $validated['flow_id'];
        $action = $validated['action'] ?? 'save';

        $defaults = $this->getDefaultBlueprintPrompts();
        $defaultBlueprint = $defaults[$flowId]['blueprint'] ?? '';
        $flowName = $defaults[$flowId]['name'] ?? ucfirst($flowId);

        $blueprints = $provider->blueprint_prompts ?? [];

        if ($action === 'reset') {
            unset($blueprints[$flowId]);
            $provider->blueprint_prompts = $blueprints;
            $provider->save();

            return response()->json([
                'success' => true,
                'message' => "Blueprint prompt untuk '{$flowName}' berhasil direset ke standar sistem.",
                'flow_id' => $flowId,
                'flow_name' => $flowName,
                'prompt_blueprint' => $defaultBlueprint,
                'is_customized' => false,
            ]);
        }

        $newBlueprint = trim((string) ($validated['prompt_blueprint'] ?? ''));
        if (empty($newBlueprint)) {
            return response()->json([
                'success' => false,
                'message' => 'Blueprint prompt tidak boleh kosong.',
            ], 422);
        }

        $blueprints[$flowId] = $newBlueprint;
        $provider->blueprint_prompts = $blueprints;
        $provider->save();

        return response()->json([
            'success' => true,
            'message' => "Blueprint prompt untuk '{$flowName}' berhasil diperbarui.",
            'flow_id' => $flowId,
            'flow_name' => $flowName,
            'prompt_blueprint' => $newBlueprint,
            'is_customized' => true,
        ]);
    }

    /**
     * Test a workflow's blueprint prompt dynamically using Frontier or Worker model based on role.
     */
    public function testBlueprintPrompt(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_uuid' => ['required', 'string', 'exists:ai_providers,uuid'],
            'flow_id' => ['required', 'string', 'in:brainstorming,elaborate,grammar,citation,summarize'],
            'prompt_blueprint' => ['nullable', 'string', 'max:5000'],
            'input_payload' => ['required', 'string', 'max:3000'],
            'override_model' => ['nullable', 'string', 'max:100'],
        ]);

        $provider = AiProvider::where('uuid', $validated['provider_uuid'])->firstOrFail();
        $flowId = $validated['flow_id'];
        $inputPayload = trim($validated['input_payload']);

        $defaults = $this->getDefaultBlueprintPrompts();
        $flowMeta = $defaults[$flowId] ?? null;
        if (! $flowMeta) {
            return response()->json(['success' => false, 'message' => 'Alur tidak valid.'], 404);
        }

        $isFrontier = ($flowMeta['role_type'] === 'frontier');
        $roleType = $isFrontier ? 'frontier' : 'worker';
        $jobRole = $isFrontier ? 'Frontier Model' : 'Worker Model';

        // Choose model: override > provider configured > default fallback
        $modelToUse = $validated['override_model'] ?? ($isFrontier ? $provider->active_frontier_model : $provider->active_worker_model);
        if (empty($modelToUse)) {
            $modelToUse = $provider->default_model ?: ($provider->models[0] ?? 'default-model');
        }

        $systemPrompt = $isFrontier ? $provider->active_frontier_system_prompt : $provider->active_worker_system_prompt;

        // Blueprint template to use
        $blueprintToUse = trim((string) ($validated['prompt_blueprint'] ?? ''));
        if (empty($blueprintToUse)) {
            $blueprintToUse = $provider->getBlueprintPrompt($flowId, $flowMeta['blueprint']);
        }

        // Compile prompt template with input payload
        $compiledPrompt = $this->compileBlueprintPrompt($blueprintToUse, $inputPayload, $flowId);

        $startTime = microtime(true);
        AiUsageMode::check($provider, $modelToUse);
        $response = $this->aiStudioService->chat(
            $provider,
            $modelToUse,
            [['role' => 'user', 'content' => $compiledPrompt]],
            $systemPrompt
        );
        $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

        if (($response['success'] ?? true) === false) {
            return response()->json($response, 502);
        }
        $content = $response['content'];
        $formattedContent = Str::markdown($content, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return response()->json([
            'success' => true,
            'flow_id' => $flowId,
            'flow_name' => $flowMeta['name'],
            'role_type' => $roleType,
            'job_role' => $jobRole,
            'role' => $jobRole,
            'model_used' => $modelToUse,
            'provider_name' => $provider->name,
            'input_payload' => $inputPayload,
            'compiled_prompt' => $compiledPrompt,
            'content' => $content,
            'output' => $content,
            'formatted_content' => $formattedContent,
            'formatted_output' => $formattedContent,
            'tokens_used' => $response['tokens_used'] ?? 150,
            'usage' => $response['usage'] ?? ['total_tokens' => $response['tokens_used'] ?? 150],
            'latency_ms' => $latencyMs,
            'executed_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Default blueprint prompt definitions for transparency matrix flows.
     */
    public function getDefaultBlueprintPrompts(): array
    {
        return [
            'brainstorming' => [
                'name' => 'Brainstorming Ide & Kerangka Bab',
                'role_type' => 'frontier',
                'blueprint' => "Sebagai konsultan metodologi penelitian ilmiah senior, rancang kerangka naskah komprehensif untuk topik: '{{topic}}'. Uraikan: (1) Latar belakang empiris dan research gap, (2) Pertanyaan penelitian utama, (3) Hipotesis teoritis teruji, (4) Pendekatan metodologi valid beserta pencegahan bias.",
                'sample_input' => 'Kembangkan kerangka bab 1 untuk penelitian pengaruh komputasi kuantum terhadap keamanan kriptografi pasca-kuantum.',
            ],
            'elaborate' => [
                'name' => 'Elaborasi Argumen & Pembahasan',
                'role_type' => 'frontier',
                'blueprint' => "Perdalam dan elaborasi argumentasi ilmiah pada naskah berikut: '{{selection}}'. Hubungkan proposisi dengan kerangka konseptual yang relevan, perjelas logika deduktif/induktif antar paragraf, diskusikan bukti penguat empiris, dan sertakan analisis counter-arguments.",
                'sample_input' => 'Implementasi model agen cerdas berbasis LLM secara signifikan menekan waktu pembuatan draf awal naskah ilmiah.',
            ],
            'grammar' => [
                'name' => 'Koreksi Ejaan & PUEBI / Gramatika',
                'role_type' => 'worker',
                'blueprint' => "Periksa dan koreksi teks masukan berikut secara deterministik sesuai standar PUEBI dan KBBI Edisi VI: '{{text}}'. Perbaiki kata non-baku, tipo, kesalahan partikel/tanda hubung, dan tanda baca. Kembalikan langsung teks yang sudah dibetulkan tanpa kalimat pembuka atau penutup.",
                'sample_input' => 'analisa ini membuktikan sistim yang di kembangkan sangat efektip dan meminimalisir jadual terlambat.',
            ],
            'citation' => [
                'name' => 'Format Sitasi & Daftar Pustaka',
                'role_type' => 'worker',
                'blueprint' => "Format data referensi berikut menjadi entri sitasi akademik baku standar {{style: APA 7th|IEEE}}: '{{reference_data}}'. Tata urutan nama belakang penulis, inisial, tahun, judul miring, nama terbitan berkala, volume, nomor, halaman, dan identifikasi DOI secara konsisten.",
                'sample_input' => 'John Doe and Jane Smith 2024 AI in Research Journal of Science vol 12 issue 3 pp 45-60 doi:10.1234/js.2024.01',
            ],
            'summarize' => [
                'name' => 'Ringkasan Eksekutif & Parafrase Cepat',
                'role_type' => 'worker',
                'blueprint' => "Ringkas teks berikut menjadi intisari eksekutif dalam {{sentence_count}} kalimat lugas bergaya formal: '{{context}}'. Ambil poin esensial, fakta angka, dan kesimpulan utama tanpa menambahkan spekulasi baru.",
                'sample_input' => 'Penelitian ini melibatkan 500 responden selama periode enam bulan dari Januari hingga Juni 2026...',
            ],
        ];
    }

    /**
     * Compile blueprint prompt template with user test payload.
     */
    public function compileBlueprintPrompt(string $blueprint, string $inputPayload, string $flowId): string
    {
        $placeholders = [
            '{{topic}}' => $inputPayload,
            '{{selection}}' => $inputPayload,
            '{{text}}' => $inputPayload,
            '{{reference_data}}' => $inputPayload,
            '{{context}}' => $inputPayload,
            '{{sentence_count}}' => '3',
            '{{style: APA 7th|IEEE}}' => 'APA 7th',
        ];

        $replaced = false;
        $compiled = $blueprint;
        foreach ($placeholders as $placeholder => $value) {
            if (str_contains($compiled, $placeholder)) {
                $compiled = str_replace($placeholder, $value, $compiled);
                $replaced = true;
            }
        }

        if (! $replaced) {
            $compiled .= "\n\nKonteks Masukan:\n".$inputPayload;
        }

        return $compiled;
    }

    /**
     * Endpoint to dynamically fetch models from a given provider endpoint.
     */
    public function fetchModelsEndpoint(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:50'],
            'base_url' => ['nullable', 'string', 'max:500'],
            'api_key' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->aiStudioService->fetchModels(
            $validated['provider'],
            $validated['base_url'] ?? null,
            $validated['api_key'] ?? null
        );

        return response()->json($result);
    }

    /**
     * Refresh models of an existing provider from its server endpoint.
     */
    public function refreshProviderModels(string $uuid): JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();

        $result = $this->aiStudioService->fetchModels(
            $provider->provider,
            $provider->base_url,
            $provider->api_key
        );

        if ($result['success'] && ! empty($result['models'])) {
            $updateData = [
                'models' => $result['models'],
                'status' => 'connected',
                'last_tested_at' => now(),
            ];

            if (! empty($result['effective_base_url'])) {
                $updateData['base_url'] = $result['effective_base_url'];
            }

            if (empty($provider->default_model) || ! in_array($provider->default_model, $result['models'], true)) {
                $updateData['default_model'] = $result['default_model'] ?? ($result['models'][0] ?? null);
            }

            if (empty($provider->frontier_model) || ! in_array($provider->frontier_model, $result['models'], true)) {
                $updateData['frontier_model'] = $result['default_model'] ?? ($result['models'][0] ?? null);
            }

            if (empty($provider->worker_model) || ! in_array($provider->worker_model, $result['models'], true)) {
                $updateData['worker_model'] = $result['models'][1] ?? ($result['models'][0] ?? null);
            }

            $provider->update($updateData);
        }

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'models' => $provider->models ?? [],
            'default_model' => $provider->default_model,
            'base_url' => $provider->base_url,
        ]);
    }

    /**
     * Get details and models of a specific AI provider for personalization.
     */
    public function getProviderModels(string $uuid): JsonResponse
    {
        $provider = AiProvider::where('uuid', $uuid)->firstOrFail();

        if (empty($provider->models) && ! empty($provider->base_url)) {
            $fetchResult = $this->aiStudioService->fetchModels(
                $provider->provider,
                $provider->base_url,
                $provider->api_key
            );
            if ($fetchResult['success'] && ! empty($fetchResult['models'])) {
                $provider->update([
                    'models' => $fetchResult['models'],
                    'default_model' => $provider->default_model ?: ($fetchResult['default_model'] ?? $fetchResult['models'][0]),
                    'base_url' => $fetchResult['effective_base_url'] ?: $provider->base_url,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'uuid' => $provider->uuid,
            'name' => $provider->name,
            'provider' => $provider->provider,
            'provider_label' => $provider->provider_label,
            'badge_color' => $provider->badge_color,
            'models' => $provider->models ?? [],
            'default_model' => $provider->default_model,
            'frontier_model' => $provider->active_frontier_model,
            'worker_model' => $provider->active_worker_model,
            'frontier_system_prompt' => $provider->active_frontier_system_prompt,
            'worker_system_prompt' => $provider->active_worker_system_prompt,
        ]);
    }

    /**
     * Parse models input string (e.g. comma separated or newlines) or array into a clean array.
     */
    protected function parseModelsInput(mixed $input): array
    {
        if (is_array($input)) {
            return array_values(array_filter(array_map('trim', $input)));
        }

        if (is_string($input)) {
            // Split by comma or newline
            $items = preg_split('/[\r\n,]+/', $input);
            $cleaned = array_filter(array_map('trim', (array) $items));

            return array_values(array_unique($cleaned));
        }

        return [];
    }
    public function setUsageMode(Request $request): \Illuminate\Http\RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', 'in:provider,local,off']])['mode'];

        return back()->withCookie(cookie('ai_usage', $mode, 60 * 24 * 365));
    }
}
