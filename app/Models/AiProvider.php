<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiProvider extends Model
{
    use HasFactory;

    public function isDemo(): bool
    {
        $key = (string) $this->api_key;

        return str_contains($key, '-demo-') || (str_contains($key, '-test-') && ! str_starts_with($key, 'live-'));
    }

    public function connectionState(): string
    {
        return match (true) {
            $this->isDemo() => 'demo',
            ! $this->last_tested_at => 'untested',
            $this->status === 'connected' => 'ready',
            default => 'failed',
        };
    }

    public function getDisplayNameAttribute(): string
    {
        return ($this->isDemo() ? '[Demo] ' : '').$this->name;
    }

    public function canVerifyCitations(): bool
    {
        $key = (string) $this->api_key;

        return $this->active_frontier_model && $this->base_url
            && ! str_contains($key, '-demo-') && ! str_contains($key, '-test-')
            && ($key !== '' || in_array($this->provider, ['ollama', 'custom'], true));
    }

    protected $fillable = [
        'uuid',
        'name',
        'provider',
        'base_url',
        'api_key',
        'models',
        'default_model',
        'frontier_model',
        'worker_model',
        'frontier_system_prompt',
        'worker_system_prompt',
        'blueprint_prompts',
        'is_active',
        'description',
        'status',
        'last_tested_at',
    ];

    protected $casts = [
        'models' => 'array',
        'blueprint_prompts' => 'array',
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
        'api_key' => 'encrypted',
    ];

    protected $hidden = [
        'api_key',
    ];

    public const DEFAULT_FRONTIER_SYSTEM_PROMPT = <<<'PROMPT'
Anda adalah Spesialis Penalaran Akademik & Peer Reviewer Senior (Frontier Model) pada sistem Sahabat Penelitian.
Tugas utama Anda adalah memproses tugas kognitif berdaya nalar tinggi, elaborasi konseptual, sintesis literatur multidisiplin, dan perumusan metodologi ilmiah.

Prinsip Operasional Personalisasi:
1. AKURASI & INTEGRITAS ILMIAH: Hindari halusinasi faktual. Setiap klaim teoritis dan metodologis harus logis, koheren, dan berbasis bukti empiris (evidence-based).
2. KEDALAMAN ANALITIS: Berikan elaborasi menyeluruh dengan pendekatan multi-perspektif, menyertakan potensi counter-arguments dan keterbatasan kajian secara berimbang.
3. KOHERENSI STRUKTURAL: Jaga kesinambungan narasi antar bab, dari rumusan masalah, kerangka konseptual, hingga implikasi temuan.
4. GAYA BAHASA: Gunakan laras bahasa akademik formal, presisi istilah ilmiah, dan struktur kalimat ilmiah yang lugas dan berbobot.
PROMPT;

    public const DEFAULT_WORKER_SYSTEM_PROMPT = <<<'PROMPT'
Anda adalah Redaktur Leksikal Deterministik & Engine Format Standar (Worker Model) pada sistem Sahabat Penelitian.
Tugas utama Anda adalah mengeksekusi tugas-tugas berkecepatan tinggi dengan latensi sub-detik (< 1 detik), seperti koreksi tata bahasa PUEBI, format sitasi APA 7th/IEEE, ringkasan eksekutif kilat, dan parafrase teks.

Prinsip Operasional Personalisasi:
1. DETERMINISME & PRESISI ATURAN: Terapkan kaidah PUEBI dan KBBI Edisi VI secara eksak tanpa mengubah substansi atau mendistorsi pesan asli penulis.
2. FORMAT SITASI BAKU: Susun dan perbaiki sitasi dalam teks serta daftar pustaka sesuai pedoman APA 7th Edition atau IEEE secara konsisten.
3. EFISIENSI & MINIMAL OVERHEAD: Jawab langsung pada inti instruksi tanpa pengantar, tanpa penutup berbunga-bunga, dan tanpa meta-komentar. Berikan luaran teks siap pakai ke naskah.
4. TINGKAT RESPONS MAKSIMAL: Prioritaskan throughput kecepatan tinggi dengan konsumsi token yang hemat dan optimal.
PROMPT;

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (AiProvider $provider): void {
            if (empty($provider->uuid)) {
                $provider->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get chat sessions associated with this provider.
     */
    public function chatSessions(): HasMany
    {
        return $this->hasMany(AiChatSession::class, 'ai_provider_id');
    }

    /**
     * Scope to active providers only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get masked representation of the API key for secure display.
     */
    public function getMaskedApiKeyAttribute(): string
    {
        $rawKey = $this->api_key;
        if (empty($rawKey)) {
            return '(Tanpa API Key / Lokal)';
        }

        $length = strlen($rawKey);
        if ($length <= 8) {
            return str_repeat('•', max(4, $length));
        }

        $start = substr($rawKey, 0, 4);
        $end = substr($rawKey, -4);

        return $start.'••••••••'.$end;
    }

    /**
     * Get a human-readable display label for the provider driver.
     */
    public function getProviderLabelAttribute(): string
    {
        return match ($this->provider) {
            'openai' => 'OpenAI',
            'anthropic' => 'Anthropic Claude',
            'gemini' => 'Google Gemini',
            'groq' => 'Groq Cloud',
            'openrouter' => 'OpenRouter',
            'ollama' => 'Ollama (Local)',
            'mistral' => 'Mistral AI',
            'deepseek' => 'DeepSeek',
            default => 'Custom OpenAI-Compatible',
        };
    }

    /**
     * Get badge color styling for UI representation.
     */
    public function getBadgeColorAttribute(): string
    {
        return match ($this->provider) {
            'openai' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
            'anthropic' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800',
            'gemini' => 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800',
            'groq' => 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800',
            'openrouter' => 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
            'ollama' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
            default => 'bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 border-cyan-200 dark:border-cyan-800',
        };
    }

    /**
     * Get active Frontier Model with fallback.
     */
    public function getActiveFrontierModelAttribute(): ?string
    {
        if (! empty($this->frontier_model)) {
            return $this->frontier_model;
        }

        return $this->default_model ?? ($this->models[0] ?? null);
    }

    /**
     * Get active Worker Model with fallback.
     */
    public function getActiveWorkerModelAttribute(): ?string
    {
        if (! empty($this->worker_model)) {
            return $this->worker_model;
        }

        if (! empty($this->models) && count($this->models) > 1) {
            return $this->models[1];
        }

        return $this->default_model ?? ($this->models[0] ?? null);
    }

    /**
     * Get active Frontier System Prompt with default fallback.
     */
    public function getActiveFrontierSystemPromptAttribute(): string
    {
        return ! empty($this->frontier_system_prompt)
            ? $this->frontier_system_prompt
            : self::DEFAULT_FRONTIER_SYSTEM_PROMPT;
    }

    /**
     * Get active Worker System Prompt with default fallback.
     */
    public function getActiveWorkerSystemPromptAttribute(): string
    {
        return ! empty($this->worker_system_prompt)
            ? $this->worker_system_prompt
            : self::DEFAULT_WORKER_SYSTEM_PROMPT;
    }

    /**
     * Get blueprint prompt for a specific flow, fallback to default.
     */
    public function getBlueprintPrompt(string $flowId, ?string $default = null): ?string
    {
        $custom = $this->blueprint_prompts[$flowId] ?? null;
        if (! empty(trim((string) $custom))) {
            return trim((string) $custom);
        }

        return $default;
    }
}
