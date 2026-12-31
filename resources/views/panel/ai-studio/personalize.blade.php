@extends('layouts.panel')

@section('title', 'Personalisasi AI')
@section('breadcrumb')
    <a class="hidden sm:inline hover:underline" href="{{ route('panel.ai-studio.index') }}">AI Studio</a>
    <span class="hidden sm:inline mx-2">/</span> Personalisasi Model
@endsection

@section('content')
<div class="model-settings space-y-6">

    <!-- Header Breadcrumb & Actions -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-2 border-b border-rule">
        <div>

            <h1>Personalisasi &amp; Transparansi Model AI</h1>
            <p class="text-sm text-metadata mt-1 max-w-3xl">
                Pilih <strong>Frontier Model</strong> untuk penalaran mendalam dan <strong>Worker Model</strong> untuk tugas rutin. Periksa instruksi setiap fitur sebelum menyimpan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a
                href="{{ route('panel.ai-studio.index', ['tab' => 'connections']) }}"
                class="min-h-11 px-3 py-2 rounded-xl border border-rule bg-surface text-xs font-semibold text-ink hover:bg-slate-50 dark:hover:bg-slate-700 transition flex items-center gap-1.5"
            >
                <i class="fa-solid fa-server text-slate-400"></i>
                <span>Koneksi Provider</span>
            </a>
            <a
                href="{{ route('panel.ai-studio.index', ['tab' => 'chat']) }}"
                class="min-h-11 px-3 py-2 rounded-xl bg-forest hover:bg-forest-hover text-on-forest text-xs font-semibold transition flex items-center gap-1.5"
            >
                <i class="fa-solid fa-comments"></i>
                <span>Obrolan AI Studio</span>
            </a>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-tint border border-rule text-forest text-sm flex items-center gap-3 animate-in fade-in">
            <i class="fa-solid fa-circle-check text-forest text-lg shrink-0"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-annotation border border-rule text-editorial text-sm flex items-center gap-3 animate-in fade-in">
            <i class="fa-solid fa-triangle-exclamation text-editorial text-lg shrink-0"></i>
            <div>
                <strong class="block font-semibold">Terdapat kesalahan pengisian:</strong>
                <ul class="list-disc list-inside text-xs mt-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- SECTION 1: Pilih AI Provider dengan Searchable Select -->
    <div class="p-5 rounded-xl bg-surface border border-rule">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <label for="personalize-provider-search-trigger" class="block text-xs font-bold uppercase tracking-wider text-metadata mb-1">
                    Langkah 1: Pilih AI Provider
                </label>
                <p class="text-xs text-metadata">
                    Pilih penyedia untuk mengatur model dan instruksi tiap tugas.
                </p>
            </div>

            <!-- Searchable Select Provider Dropdown -->
            <div class="w-full md:w-80 relative" id="personalize-provider-searchable-wrapper">
                <!-- Hidden Native Select -->
                <select id="personalize-provider-select" name="provider_select" class="hidden">
                    @forelse($providers as $p)
                        <option
                            value="{{ $p->uuid }}"
                            {{ ($selectedProvider && $selectedProvider->uuid === $p->uuid) ? 'selected' : '' }}
                            data-name="{{ $p->name }}"
                            data-label="{{ $p->provider_label }}"
                            data-badge="{{ $p->badge_color }}"
                            data-driver="{{ $p->provider }}"
                        >
                            {{ $p->name }} ({{ $p->provider_label }})
                        </option>
                    @empty
                        <option value="" disabled selected>Belum ada provider aktif</option>
                    @endforelse
                </select>

                <!-- Trigger Button -->
                <button
                    type="button"
                    id="personalize-provider-search-trigger"
                    onclick="togglePersonalizeProviderDropdown()"
                    class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border border-rule bg-slate-50 dark:bg-slate-800/90 text-xs sm:text-sm font-semibold text-ink focus:ring-2 focus:ring-forest focus:outline-none cursor-pointer flex items-center justify-between text-left transition hover:border-forest dark:hover:border-forest"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                >
                    <span id="personalize-provider-selected-text" class="truncate flex items-center gap-2 font-semibold">
                        @if($selectedProvider)
                            <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                            <span class="truncate font-bold text-ink">{{ $selectedProvider->name }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-normal shrink-0 {{ $selectedProvider->badge_color }}">{{ $selectedProvider->provider_label }}</span>
                        @else
                            <span class="text-slate-400">Pilih AI Provider</span>
                        @endif
                    </span>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-500">
                        <i id="personalize-provider-chevron" class="fa-solid fa-chevron-down text-xs transition-transform duration-150"></i>
                    </div>
                </button>

                <!-- Dropdown Search Panel -->
                <div
                    id="personalize-provider-dropdown"
                    class="hidden absolute z-50 left-0 right-0 mt-1.5 bg-surface rounded-xl border border-rule shadow-2xl overflow-hidden animate-in fade-in zoom-in-95"
                >
                    <!-- Search Input Inside Select -->
                    <div class="p-2.5 border-b border-rule bg-slate-50/80 dark:bg-slate-800/60">
                        <div class="relative">
                            <input
                                type="text"
                                id="personalize-provider-search-input"
                                placeholder="Cari AI provider..."
                                class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-rule bg-surface text-ink placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-forest"
                                oninput="filterPersonalizeProviders()"
                                autocomplete="off"
                            />
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-2.5 top-2.5 pointer-events-none"></i>
                        </div>
                    </div>

                    <!-- List of Providers -->
                    <ul
                        id="personalize-provider-options-list"
                        class="max-h-56 overflow-y-auto p-1.5 divide-y divide-rule text-xs"
                        role="listbox"
                    >
                        @forelse($providers as $p)
                            <li
                                class="personalize-provider-option-item p-2.5 rounded-xl hover:bg-tint cursor-pointer flex items-center justify-between transition-colors {{ ($selectedProvider && $selectedProvider->uuid === $p->uuid) ? 'bg-tint font-bold' : '' }}"
                                data-uuid="{{ $p->uuid }}"
                                data-name="{{ $p->name }}"
                                data-label="{{ $p->provider_label }}"
                                data-badge="{{ $p->badge_color }}"
                                onclick="selectPersonalizeProvider('{{ $p->uuid }}')"
                                role="option"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                                    <span class="provider-option-name truncate text-ink">{{ $p->name }}</span>
                                </div>
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-normal {{ $p->badge_color }} shrink-0">
                                    {{ $p->provider_label }}
                                </span>
                            </li>
                        @empty
                            <li class="p-3 text-center text-slate-400 text-xs">Belum ada provider aktif</li>
                        @endforelse
                    </ul>

                    <!-- Empty state -->
                    <div id="personalize-provider-empty-result" class="hidden p-3 text-center text-xs text-metadata">
                        Provider tidak ditemukan
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($selectedProvider)
        <!-- SECTION 2: Daftar Model yang Terdaftar pada Provider Terpilih -->
        <div class="p-5 rounded-xl bg-surface border border-rule">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-ink flex items-center gap-2">
                        <i class="fa-solid fa-layer-group text-forest"></i>
                        Model yang Terdaftar pada {{ $selectedProvider->name }}
                    </h2>
                    <p class="text-xs text-metadata mt-0.5">
                    Tentukan peran setiap model di bawah ini.
                    </p>
                </div>
                <div class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-paper font-semibold">
                        <span id="registered-models-count">{{ is_array($selectedProvider->models) ? count($selectedProvider->models) : 0 }}</span> model
                    </span>
                </div>
            </div>

            <!-- Model Tags/Badges Grid -->
            <div id="registered-models-container" class="flex flex-wrap gap-2.5">
                @if(is_array($selectedProvider->models) && count($selectedProvider->models) > 0)
                    @foreach($selectedProvider->models as $m)
                        @php
                            $isFrontier = ($selectedProvider->active_frontier_model === $m);
                            $isWorker = ($selectedProvider->active_worker_model === $m);
                        @endphp
                        <div
                            class="model-tag-card px-3 py-2 rounded-xl border flex items-center gap-2 transition-all {{ $isFrontier ? 'bg-tint border-rule text-forest ring-1 ring-forest' : ($isWorker ? 'bg-tint border-rule text-forest ring-1 ring-forest' : 'bg-paper border-rule text-ink') }}"
                            data-model-name="{{ $m }}"
                        >
                            <span class="font-mono text-xs font-bold">{{ $m }}</span>
                            @if($isFrontier)
                                <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-tint text-forest flex items-center gap-1">
                                    <i class="fa-solid fa-brain text-[9px]"></i> Frontier
                                </span>
                        @endif
                        @if($isWorker)
                                <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-tint text-forest flex items-center gap-1">
                                    <i class="fa-solid fa-bolt text-[9px]"></i> Worker
                                </span>
                        @endif
                        @if(!$isFrontier && !$isWorker)
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-metadata">
                                    Tersedia
                                </span>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div class="w-full p-4 rounded-xl border border-dashed border-rule text-center text-xs text-metadata">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-1.5"></i>
                        Belum ada model yang didaftarkan pada provider ini. Anda dapat mengedit provider di menu Koneksi Provider.
                    </div>
                @endif
            </div>
        </div>

        <!-- SECTION 3: Form Alokasi Frontier Model & Worker Model dengan Detail Prompt Personalisasi -->
        <form id="form-personalize" action="{{ route('panel.ai-studio.personalize.save') }}" method="POST">
            @csrf
            <input type="hidden" name="provider_uuid" id="input-provider-uuid" value="{{ $selectedProvider->uuid }}">

            <div class="model-roles grid grid-cols-1 lg:grid-cols-2 gap-6">

                <div class="min-w-0">
                    <div>
                        <h3 class="text-lg font-semibold">Frontier Model</h3>
                        <p class="text-sm text-metadata mb-4">Penyusunan argumen, kajian teori, dan tinjauan metode.</p>
                        <!-- Searchable Frontier Model Dropdown -->
                        <div class="mb-5 relative" id="frontier-model-searchable-wrapper">
                            <label for="frontier-model-search-trigger" class="block text-xs font-bold uppercase tracking-wider text-forest mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-crosshairs text-forest"></i>
                            Model penalaran
                            </label>

                            <!-- Native Hidden Select for Form Submission and Test Compatibility -->
                            <select
                                id="frontier-model-select"
                                name="frontier_model"
                                class="hidden"
                                required
                            >
                                @if(is_array($selectedProvider->models))
                                    @foreach($selectedProvider->models as $m)
                                        <option value="{{ $m }}" {{ ($selectedProvider->active_frontier_model === $m) ? 'selected' : '' }}>
                                            {{ $m }} {{ ($selectedProvider->active_frontier_model === $m) ? '(Saat Ini)' : '' }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="{{ $selectedProvider->default_model }}" selected>{{ $selectedProvider->default_model }}</option>
                                @endif
                            </select>

                            <!-- Searchable Trigger Button -->
                            <button
                                type="button"
                                id="frontier-model-search-trigger"
                                onclick="toggleFrontierModelDropdown()"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-rule bg-tint text-xs sm:text-sm font-bold text-ink focus:ring-2 focus:ring-forest focus:outline-none cursor-pointer flex items-center justify-between text-left transition hover:border-forest dark:hover:border-forest"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                            >
                                <span id="frontier-model-selected-text" class="truncate flex items-center gap-2 font-mono font-bold">
                                    <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                                    <span class="truncate">{{ $selectedProvider->active_frontier_model ?? 'Pilih Frontier Model' }}</span>
                                </span>
                                <div class="pointer-events-none flex items-center pl-2 text-forest">
                                    <i id="frontier-model-chevron" class="fa-solid fa-chevron-down text-xs transition-transform duration-150"></i>
                                </div>
                            </button>

                            <!-- Searchable Dropdown Panel -->
                            <div
                                id="frontier-model-dropdown"
                                class="hidden absolute z-30 left-0 right-0 mt-1.5 bg-surface rounded-xl border border-rule shadow-2xl overflow-hidden animate-in fade-in zoom-in-95"
                            >
                                <!-- Search Input Inside Select -->
                                <div class="p-2 border-b border-rule bg-tint">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            id="frontier-model-search-input"
                                            placeholder="Cari model frontier..."
                                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-rule bg-surface text-ink placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-forest"
                                            oninput="filterFrontierModels()"
                                            autocomplete="off"
                                        />
                                        <i class="fa-solid fa-magnifying-glass text-purple-400 text-xs absolute left-2.5 top-2.5 pointer-events-none"></i>
                                    </div>
                                </div>

                                <!-- List of Models -->
                                <ul
                                    id="frontier-model-options-list"
                                    class="max-h-48 overflow-y-auto p-1 divide-y divide-rule text-xs font-mono"
                                    role="listbox"
                                >
                                    @if(is_array($selectedProvider->models))
                                        @foreach($selectedProvider->models as $m)
                                            <li
                                                class="frontier-model-option-item p-2.5 rounded-lg hover:bg-tint cursor-pointer flex items-center justify-between transition-colors {{ ($selectedProvider->active_frontier_model === $m) ? 'bg-tint font-bold text-forest' : 'text-ink' }}"
                                                data-model="{{ $m }}"
                                                onclick="selectFrontierModel('{{ $m }}')"
                                                role="option"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                                    <span class="frontier-option-model-name truncate">{{ $m }}</span>
                                                </div>
                                                @if($selectedProvider->active_frontier_model === $m)
                                                    <span class="text-[10px] px-1.5 py-0.2 rounded font-sans font-bold bg-tint text-forest">
                                                        Aktif
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>

                                <!-- Empty search result -->
                                <div id="frontier-model-empty-result" class="hidden p-3 text-center text-xs text-metadata font-sans">
                                    Model tidak ditemukan
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label for="frontier-system-prompt-input" class="text-xs font-bold text-forest flex items-center gap-1.5">
                                    <i class="fa-solid fa-terminal text-forest"></i>
                                Instruksi untuk Frontier
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onclick="copyPromptText('frontier-system-prompt-input', 'System Prompt Frontier')"
                                        class="px-2 py-0.5 rounded-md bg-tint hover:bg-tint  text-[10px] font-bold text-forest transition flex items-center gap-1 cursor-pointer"
                                        title="Salin Prompt"
                                    >
                                        <i class="fa-solid fa-copy"></i> Salin
                                    </button>
                                    <button
                                        type="button"
                                        onclick="resetPromptToDefault('frontier')"
                                        class="px-2 py-0.5 rounded-md bg-paper hover:bg-slate-200 dark:hover:bg-slate-700 text-[10px] font-medium text-metadata transition"
                                        title="Kembalikan ke prompt standar"
                                    >
                                        Reset
                                    </button>
                                </div>
                            </div>
                            <p class="text-[11px] text-metadata mb-2">
                            Jelaskan cara menilai argumen dan bukti dalam naskah.
                            </p>
                            <textarea
                                id="frontier-system-prompt-input"
                                name="frontier_system_prompt"
                                rows="6"
                                class="w-full p-2.5 rounded-lg border border-rule bg-surface text-xs font-mono text-ink focus:outline-none focus:ring-2 focus:ring-forest leading-relaxed"
                                placeholder="Masukkan system prompt kustom untuk model Frontier..."
                            >{{ $selectedProvider->active_frontier_system_prompt }}</textarea>
                        </div>

                        <!-- Division of Labor Tasks list -->
                        <div class="space-y-2 border-t border-rule pt-3">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                Tugas yang Diarahkan ke Frontier:
                            </div>
                            @foreach($divisionOfLabor['frontier']['tasks'] as $t)
                                <div class="py-1 flex items-start gap-2 text-sm">
                                    <i class="fa-solid fa-circle-check text-forest mt-0.5 shrink-0"></i>
                                    <div class="min-w-0">
                                        <div class="font-bold text-ink">{{ $t['name'] }}</div>
                                        <div class="text-[11px] text-metadata mt-0.5 leading-snug">{{ $t['desc'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>

                <div class="min-w-0">
                    <div>
                        <h3 class="text-lg font-semibold">Worker Model</h3>
                        <p class="text-sm text-metadata mb-4">Pemeriksaan ejaan, perapian sitasi, dan ringkasan teks.</p>
                        <!-- Searchable Worker Model Dropdown -->
                        <div class="mb-5 relative" id="worker-model-searchable-wrapper">
                            <label for="worker-model-search-trigger" class="block text-xs font-bold uppercase tracking-wider text-forest mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-crosshairs text-forest"></i>
                            Model penyuntingan
                            </label>

                            <!-- Native Hidden Select for Form Submission and Test Compatibility -->
                            <select
                                id="worker-model-select"
                                name="worker_model"
                                class="hidden"
                                required
                            >
                                @if(is_array($selectedProvider->models))
                                    @foreach($selectedProvider->models as $m)
                                        <option value="{{ $m }}" {{ ($selectedProvider->active_worker_model === $m) ? 'selected' : '' }}>
                                            {{ $m }} {{ ($selectedProvider->active_worker_model === $m) ? '(Saat Ini)' : '' }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="{{ $selectedProvider->default_model }}" selected>{{ $selectedProvider->default_model }}</option>
                                @endif
                            </select>

                            <!-- Searchable Trigger Button -->
                            <button
                                type="button"
                                id="worker-model-search-trigger"
                                onclick="toggleWorkerModelDropdown()"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-rule bg-tint text-xs sm:text-sm font-bold text-ink focus:ring-2 focus:ring-forest focus:outline-none cursor-pointer flex items-center justify-between text-left transition hover:border-forest dark:hover:border-forest"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                            >
                                <span id="worker-model-selected-text" class="truncate flex items-center gap-2 font-mono font-bold">
                                    <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                                    <span class="truncate">{{ $selectedProvider->active_worker_model ?? 'Pilih Worker Model' }}</span>
                                </span>
                                <div class="pointer-events-none flex items-center pl-2 text-forest">
                                    <i id="worker-model-chevron" class="fa-solid fa-chevron-down text-xs transition-transform duration-150"></i>
                                </div>
                            </button>

                            <!-- Searchable Dropdown Panel -->
                            <div
                                id="worker-model-dropdown"
                                class="hidden absolute z-30 left-0 right-0 mt-1.5 bg-surface rounded-xl border border-rule shadow-2xl overflow-hidden animate-in fade-in zoom-in-95"
                            >
                                <!-- Search Input Inside Select -->
                                <div class="p-2 border-b border-rule bg-tint">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            id="worker-model-search-input"
                                            placeholder="Cari model worker..."
                                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-rule bg-surface text-ink placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-forest"
                                            oninput="filterWorkerModels()"
                                            autocomplete="off"
                                        />
                                        <i class="fa-solid fa-magnifying-glass text-emerald-400 text-xs absolute left-2.5 top-2.5 pointer-events-none"></i>
                                    </div>
                                </div>

                                <!-- List of Models -->
                                <ul
                                    id="worker-model-options-list"
                                    class="max-h-48 overflow-y-auto p-1 divide-y divide-rule text-xs font-mono"
                                    role="listbox"
                                >
                                    @if(is_array($selectedProvider->models))
                                        @foreach($selectedProvider->models as $m)
                                            <li
                                                class="worker-model-option-item p-2.5 rounded-lg hover:bg-tint cursor-pointer flex items-center justify-between transition-colors {{ ($selectedProvider->active_worker_model === $m) ? 'bg-tint font-bold text-forest' : 'text-ink' }}"
                                                data-model="{{ $m }}"
                                                onclick="selectWorkerModel('{{ $m }}')"
                                                role="option"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                                    <span class="worker-option-model-name truncate">{{ $m }}</span>
                                                </div>
                                                @if($selectedProvider->active_worker_model === $m)
                                                    <span class="text-[10px] px-1.5 py-0.2 rounded font-sans font-bold bg-tint text-forest">
                                                        Aktif
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>

                                <!-- Empty search result -->
                                <div id="worker-model-empty-result" class="hidden p-3 text-center text-xs text-metadata font-sans">
                                    Model tidak ditemukan
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label for="worker-system-prompt-input" class="text-xs font-bold text-forest flex items-center gap-1.5">
                                    <i class="fa-solid fa-terminal text-forest"></i>
                                    Instruksi untuk Worker
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onclick="copyPromptText('worker-system-prompt-input', 'System Prompt Worker')"
                                        class="px-2 py-0.5 rounded-md bg-tint hover:bg-tint  text-[10px] font-bold text-forest transition flex items-center gap-1 cursor-pointer"
                                        title="Salin Prompt"
                                    >
                                        <i class="fa-solid fa-copy"></i> Salin
                                    </button>
                                    <button
                                        type="button"
                                        onclick="resetPromptToDefault('worker')"
                                        class="px-2 py-0.5 rounded-md bg-paper hover:bg-slate-200 dark:hover:bg-slate-700 text-[10px] font-medium text-metadata transition"
                                        title="Kembalikan ke prompt standar"
                                    >
                                        Reset
                                    </button>
                                </div>
                            </div>
                            <p class="text-[11px] text-metadata mb-2">
                            Tentukan ejaan, gaya sitasi, dan bentuk keluaran.
                            </p>
                            <textarea
                                id="worker-system-prompt-input"
                                name="worker_system_prompt"
                                rows="6"
                                class="w-full p-2.5 rounded-lg border border-rule bg-surface text-xs font-mono text-ink focus:outline-none focus:ring-2 focus:ring-forest leading-relaxed"
                                placeholder="Masukkan system prompt kustom untuk model Worker..."
                            >{{ $selectedProvider->active_worker_system_prompt }}</textarea>
                        </div>

                        <!-- Division of Labor Tasks list -->
                        <div class="space-y-2 border-t border-rule pt-3">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                Tugas yang Diarahkan ke Worker:
                            </div>
                            @foreach($divisionOfLabor['worker']['tasks'] as $t)
                                <div class="py-1 flex items-start gap-2 text-sm">
                                    <i class="fa-solid fa-circle-check text-forest mt-0.5 shrink-0"></i>
                                    <div class="min-w-0">
                                        <div class="font-bold text-ink">{{ $t['name'] }}</div>
                                        <div class="text-[11px] text-metadata mt-0.5 leading-snug">{{ $t['desc'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>

            </div>

            <!-- Save Action Bar -->
            <div class="mt-6 p-4 rounded-xl bg-surface border border-rule flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-metadata flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved text-forest text-sm"></i>
                    <span>Pengaturan personalisasi model dan direktif system prompt tersimpan secara persisten pada basis data AI Provider.</span>
                </div>
                <button
                    type="submit"
                    id="btn-save-personalize"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-forest hover:bg-forest-hover active:scale-98 text-on-forest text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Konfigurasi Personalisasi</span>
                </button>
            </div>
        </form>

        <!-- SECTION 4: Matriks Transparansi Alokasi Komputasi & Detail Blueprint Prompt -->
        <div class="p-6 rounded-xl bg-surface border border-rule">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-ink flex items-center gap-2">
                        <i class="fa-solid fa-diagram-project text-forest"></i>
                        Matriks Transparansi Alokasi Komputasi
                    </h2>
                    <p class="text-xs text-metadata mt-0.5">
                        Tinjau model dan instruksi yang digunakan untuk setiap fitur.
                    </p>
                </div>
                <div class="text-xs text-metadata flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-tint text-forest font-semibold border border-rule">
                        <i class="fa-solid fa-code text-xs"></i> 5 Alur Terpetakan
                    </span>
                </div>
            </div>

            <!-- Transparency Matrix Table -->
            <div class="overflow-x-auto rounded-xl border border-rule">
                <table class="record-table flow-table w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-rule text-[11px] font-bold uppercase tracking-wider text-metadata bg-slate-50 dark:bg-slate-800/60">
                            <th class="py-3 px-4">Alur / Fitur Sistem</th>
                            <th class="py-3 px-4">Peran</th>
                            <th class="py-3 px-4">Model Eksekutor</th>
                            <th class="py-3 px-4">Karakteristik Alokasi</th>
                            <th class="py-3 px-4">Alasan Transparansi</th>
                            <th class="py-3 px-4 text-center">Detail Prompt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach($transparencyMatrix as $row)
                            @php
                                $isFrontier = ($row['role_type'] === 'frontier');
                                $activeModel = $isFrontier ? $selectedProvider->active_frontier_model : $selectedProvider->active_worker_model;
                                $matrixModelId = match($row['id']) {
                                    'brainstorming' => 'matrix-frontier-model-1',
                                    'elaborate' => 'matrix-frontier-model-2',
                                    'grammar' => 'matrix-worker-model-1',
                                    'citation' => 'matrix-worker-model-2',
                                    'summarize' => 'matrix-worker-model-3',
                                    default => 'matrix-model-'.$row['id'],
                                };
                            @endphp
                            <!-- Main Row -->
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-semibold text-ink">
                                    <i class="{{ $row['icon'] }} mr-1.5"></i>
                                    {{ $row['name'] }}
                                </td>
                                <td class="py-3 px-4">
                                    @if($isFrontier)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-forest dark:bg-purple-950 dark:text-purple-300 border border-rule inline-flex items-center gap-1">
                                            <i class="fa-solid fa-brain text-[9px]"></i> Frontier Model
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-forest dark:bg-emerald-950 dark:text-emerald-300 border border-rule inline-flex items-center gap-1">
                                            <i class="fa-solid fa-bolt text-[9px]"></i> Worker Model
                                        </span>
                                    @endif
                                </td>
                                <td data-label="Model" class="py-3 px-4 font-mono font-bold {{ $isFrontier ? 'text-forest' : 'text-forest' }}" id="{{ $matrixModelId }}">
                                    {{ $activeModel }}
                                </td>
                                <td data-label="Alokasi" class="py-3 px-4 text-metadata font-medium">
                                    {{ $row['allocation_characteristics'] }}
                                </td>
                                <td data-label="Alasan" class="py-3 px-4 text-metadata">
                                    {{ $row['transparency_reason'] }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button
                                        type="button"
                                        onclick="toggleRowPromptDetail('{{ $row['id'] }}')"
                                        id="btn-inspect-prompt-{{ $row['id'] }}"
                                        class="px-2.5 py-1 rounded-lg border {{ $isFrontier ? 'border-rule text-forest bg-tint hover:bg-tint' : 'border-rule text-forest bg-tint hover:bg-tint' }} text-[11px] font-semibold transition flex items-center gap-1.5 mx-auto cursor-pointer"
                                        aria-controls="matrix-prompt-detail-{{ $row['id'] }}" aria-expanded="false"
                                    >
                                        <i class="fa-solid fa-code text-[10px]"></i>
                                        <span>Blueprint Prompt</span>
                                        <i id="chevron-prompt-{{ $row['id'] }}" class="fa-solid fa-chevron-down text-[9px] transition-transform duration-150"></i>
                                    </button>
                                </td>
                            </tr>

                            <!-- Expandable Prompt Detail Row -->
                            <tr id="matrix-prompt-detail-{{ $row['id'] }}" class="hidden flow-details bg-slate-50/60 dark:bg-slate-950/50 border-b border-rule">
                                <td colspan="6" class="p-4 sm:p-5">
                                    <div class="rounded-xl border {{ $isFrontier ? 'border-rule bg-tint' : 'border-rule bg-tint' }} p-4 space-y-4">
                                        <!-- Header Detail -->
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-rule">
                                            <div class="flex items-center gap-2">
                                                <span class="w-6 h-6 rounded-md {{ $isFrontier ? 'bg-tint text-forest' : 'bg-tint text-forest' }} flex items-center justify-center text-xs">
                                                    <i class="{{ $row['icon'] }}"></i>
                                                </span>
                                                <h4 class="font-bold text-ink text-xs sm:text-sm">
                                                    Cetak Biru Prompt: {{ $row['name'] }}
                                                </h4>
                                                <span id="badge-status-{{ $row['id'] }}">
                                                    @if(!empty($row['is_customized']))
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-tint text-forest border border-rule flex items-center gap-1">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-forest"></span> Terkustomisasi
                                                        </span>
                                                    @else
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-rule">
                                                            Default Sistem
                                                        </span>
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface border border-rule text-metadata">
                                                    Temp: {{ $row['temperature'] }} | MaxTokens: {{ $row['max_tokens'] }} | Target: {{ $row['latency_target'] }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Blueprint Prompt Editor -->
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <label for="textarea-blueprint-{{ $row['id'] }}" class="text-[11px] font-bold text-ink uppercase tracking-wider flex items-center gap-1.5">
                                                    <i class="fa-solid fa-code {{ $isFrontier ? 'text-forest' : 'text-forest' }}"></i>
                                                    Template Blueprint Prompt (Dapat Diperbarui):
                                                </label>
                                                <span class="text-[10px] text-slate-400">Gunakan tag variabel dinamis seperti <code class="px-1 py-0.5 rounded bg-paper text-forest font-mono">@{{topic}}</code> / <code class="px-1 py-0.5 rounded bg-paper text-forest font-mono">@{{selection}}</code> / <code class="px-1 py-0.5 rounded bg-paper text-forest font-mono">@{{text}}</code></span>
                                            </div>
                                            <textarea
                                                id="textarea-blueprint-{{ $row['id'] }}"
                                                rows="4"
                                                class="w-full p-3 rounded-xl bg-slate-900 text-slate-100 text-xs font-mono leading-relaxed border border-slate-700 focus:border-forest focus:ring-1 focus:ring-forest focus:outline-none transition resize-y"
                                                placeholder="Tulis template blueprint prompt..."
                                                data-default="{{ $row['default_blueprint'] }}"
                                            >{{ $row['prompt_blueprint'] }}</textarea>

                                            <!-- Blueprint Action Controls -->
                                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        id="btn-save-blueprint-{{ $row['id'] }}"
                                                        onclick="saveFlowBlueprint('{{ $row['id'] }}')"
                                                        class="px-3 py-1.5 rounded-lg {{ $isFrontier ? 'bg-forest hover:bg-forest-hover' : 'bg-forest hover:bg-forest-hover' }} text-on-forest text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-floppy-disk"></i>
                                                        <span>Simpan Perubahan Blueprint</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        id="btn-reset-blueprint-{{ $row['id'] }}"
                                                        onclick="resetFlowBlueprint('{{ $row['id'] }}')"
                                                        class="px-3 py-1.5 rounded-lg border border-rule bg-surface text-ink hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-rotate-left"></i>
                                                        <span>Reset ke Default</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onclick="copyPromptText('textarea-blueprint-{{ $row['id'] }}', 'Blueprint Prompt {{ $row['name'] }}')"
                                                        class="px-3 py-1.5 rounded-lg border border-rule bg-surface text-ink hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-copy"></i>
                                                        <span>Salin Blueprint</span>
                                                    </button>
                                                </div>
                                                <div id="feedback-blueprint-{{ $row['id'] }}" class="text-xs font-medium"></div>
                                            </div>
                                        </div>

                                        <!-- Interactive Direct Testing Section -->
                                        <div class="rounded-xl border border-rule bg-surface p-4 space-y-3">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-rule">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-6 h-6 rounded-md bg-tint text-forest flex items-center justify-center text-xs">
                                                        <i class="fa-solid fa-vial"></i>
                                                    </span>
                                                    <h5 class="text-xs font-bold text-ink">
                                                        Uji Langsung Hasil Blueprint Model
                                                    </h5>
                                                </div>
                                                <div>
                                                    @if($isFrontier)
                                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-100 text-forest dark:bg-purple-950 dark:text-purple-300 border border-rule inline-flex items-center gap-1.5">
                                                            <i class="fa-solid fa-brain text-[9px]"></i>
                                                            <span>Frontier Model:</span>
                                                            <span class="test-runner-model-label-frontier font-mono font-bold">{{ $activeModel }}</span>
                                                        </span>
                                                    @else
                                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-forest dark:bg-emerald-950 dark:text-emerald-300 border border-rule inline-flex items-center gap-1.5">
                                                            <i class="fa-solid fa-bolt text-[9px]"></i>
                                                            <span>Worker Model:</span>
                                                            <span class="test-runner-model-label-worker font-mono font-bold">{{ $activeModel }}</span>
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <p class="text-xs text-metadata">
                                                Uji eksekusi blueprint prompt ini secara langsung menggunakan <strong>{{ $row['role'] }}</strong> yang terpasang untuk melihat respons dan mengevaluasi ketepatan luaran.
                                            </p>

                                            <!-- Test Input Box -->
                                            <div class="space-y-1">
                                                <label for="test-input-{{ $row['id'] }}" class="text-[11px] font-bold text-ink uppercase tracking-wider flex items-center gap-1">
                                                    <i class="fa-solid fa-arrow-right-to-bracket text-forest"></i>
                                                    Masukan Konteks Pengguna (Payload Uji):
                                                </label>
                                                <textarea
                                                    id="test-input-{{ $row['id'] }}"
                                                    rows="2"
                                                    class="w-full p-2.5 rounded-xl border border-rule bg-paper text-ink text-xs font-mono leading-relaxed focus:ring-2 focus:ring-forest focus:outline-none transition resize-y"
                                                    placeholder="Tuliskan payload teks uji..."
                                                >{{ $row['sample_input'] }}</textarea>
                                            </div>

                                            <!-- Test Action Button -->
                                            <div class="flex items-center justify-between gap-2 pt-1">
                                                <span class="text-[10px] text-slate-400">
                                                    Peran eksekusi otomatis disesuaikan ke: <strong>{{ $row['role'] }}</strong>
                                                </span>
                                                <button
                                                    type="button"
                                                    id="btn-run-test-{{ $row['id'] }}"
                                                    onclick="testFlowBlueprint('{{ $row['id'] }}')"
                                                    class="px-4 py-2 rounded-xl {{ $isFrontier ? 'bg-forest hover:bg-forest-hover' : 'bg-forest hover:bg-forest-hover' }} text-on-forest text-xs font-bold transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                                >
                                                    <i class="fa-solid fa-play text-[10px]"></i>
                                                    <span>Tes Hasil Model ({{ $row['role'] }})</span>
                                                </button>
                                            </div>

                                            <!-- Live Test Result Output Container -->
                                            <div id="test-result-wrapper-{{ $row['id'] }}" class="hidden p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-rule space-y-2 animate-in fade-in">
                                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-rule text-xs">
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-bold text-ink flex items-center gap-1.5">
                                                            <i class="fa-solid fa-square-check text-forest"></i>
                                                            Hasil Uji Eksekusi Model
                                                        </span>
                                                        <span id="test-meta-model-{{ $row['id'] }}" class="font-mono text-[11px] font-bold {{ $isFrontier ? 'text-forest' : 'text-forest' }}"></span>
                                                    </div>
                                                    <div class="flex items-center gap-2 text-[10px] text-metadata font-mono">
                                                        <span id="test-meta-latency-{{ $row['id'] }}" class="px-1.5 py-0.5 rounded bg-surface border border-rule"></span>
                                                        <span id="test-meta-tokens-{{ $row['id'] }}" class="px-1.5 py-0.5 rounded bg-surface border border-rule"></span>
                                                        <span id="test-meta-time-{{ $row['id'] }}" class="text-slate-400"></span>
                                                    </div>
                                                </div>

                                                <div id="test-output-formatted-{{ $row['id'] }}" class="prose prose-xs dark:prose-invert max-w-none text-ink text-xs leading-relaxed font-sans p-3 rounded-lg bg-surface border border-rule select-text"></div>

                                                <div class="flex items-center justify-between pt-1 text-[11px]">
                                                    <span class="text-[10px] text-slate-400">Luaran respons di-render sesuai format markdown.</span>
                                                    <button
                                                        type="button"
                                                        onclick="copyElementText('test-output-formatted-{{ $row['id'] }}', 'Hasil Uji Model')"
                                                        class="px-2.5 py-1 rounded-md bg-surface border border-rule hover:bg-slate-100 dark:hover:bg-slate-800 text-ink text-[10px] font-bold transition flex items-center gap-1 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-copy"></i> Salin Hasil Uji
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Verified Reference Baseline -->
                                        <div class="p-3 rounded-lg bg-white/70 dark:bg-slate-900/60 border border-rule text-xs">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 flex items-center gap-1">
                                                <i class="fa-solid fa-clipboard-check text-forest"></i> Standar Contoh Luaran Terverifikasi:
                                            </div>
                                            <p class="font-mono text-ink text-[11px] leading-relaxed">
                                                "{{ $row['sample_output'] }}"
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 5: Cetak Biru Arsitektur Prompt Personalisasi (Prompt Engineering Blueprints) -->
        <div class="p-6 rounded-xl bg-surface border border-rule">
            <div class="mb-4">
                <h3 class="text-base font-bold text-ink flex items-center gap-2">
                    <i class="fa-solid fa-compass-drafting text-forest"></i>
                    Arsitektur &amp; Prinsip Rekayasa Prompt Personalisasi
                </h3>
                <p class="text-xs text-metadata mt-0.5">
                    Memahami bagaimana rancangan prompt pada masing-masing peran memaksimalkan kualitas riset ilmiah dan memangkas waktu respons.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <!-- Blueprint Frontier Box -->
                <div class="p-4 rounded-xl border border-rule bg-tint flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 font-bold text-forest text-sm mb-2">
                            <span class="w-6 h-6 rounded bg-tint text-forest flex items-center justify-center text-xs">
                                <i class="fa-solid fa-brain"></i>
                            </span>
                            Frontier Prompt Blueprint (Penalaran Kritis)
                        </div>
                        <ul class="space-y-2 text-metadata leading-relaxed">
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Scientific Chain-of-Thought (CoT):</strong> Prompt menginstruksikan model untuk memecah masalah penelitian ke dalam tahapan premis, telaah bukti empiris, dan deduksi logis sebelum memberikan kesimpulan.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Pencegahan Halusinasi Metodologis:</strong> Diberikan restriksi ketat agar model tidak mengarang rujukan atau mengklaim signifikansi statistik tanpa landasan data primer/sekunder yang sah.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Koherensi Antar Bab:</strong> Memanfaatkan jendela konteks besar (hingga 2M tokens) untuk menjaga konsistensi istilah teknis dan hipotesis dari bab pendahuluan hingga penutup.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-4 pt-3 border-t border-rule text-[11px] text-forest font-semibold flex items-center justify-between">
                        <span>Fokus Utama: Bobot Akademik</span>
                        <span>Estimasi Token: Tinggi</span>
                    </div>
                </div>

                <!-- Blueprint Worker Box -->
                <div class="p-4 rounded-xl border border-rule bg-tint flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 font-bold text-forest text-sm mb-2">
                            <span class="w-6 h-6 rounded bg-tint text-forest flex items-center justify-center text-xs">
                                <i class="fa-solid fa-bolt"></i>
                            </span>
                            Worker Prompt Blueprint (Kecepatan Deterministik)
                        </div>
                        <ul class="space-y-2 text-metadata leading-relaxed">
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Zero-Overhead Response:</strong> Prompt melarang salam pembuka, kesimpulan basa-basi, atau meta-komentar sehingga teks hasil koreksi langsung dapat ditransklusikan ke editor tanpa pembersihan manual.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Presisi Leksikal & Regex Parsing:</strong> Menjamin kepatuhan 100% pada kaidah baku PUEBI dan pola penataan sitasi APA 7th / IEEE dengan suhu deterministik (Temperature = 0.0).</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-forest mt-0.5 shrink-0"></i>
                                <span><strong>Sub-Second Latency (&lt; 1 Detik):</strong> Perintah difokuskan pada manipulasi teks lokal sehingga waktu transmisi token awal (Time-to-First-Token) ditekan hingga di bawah 800 milidetik.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-4 pt-3 border-t border-rule text-[11px] text-forest font-semibold flex items-center justify-between">
                        <span>Fokus Utama: Efisiensi Latensi</span>
                        <span>Estimasi Token: Minimal</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 6: Simulasi Interaktif Alokasi Tugas (Interactive Dispatch Tester) -->
        <div class="p-6 rounded-xl bg-paper border border-rule">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-forest mb-1">
                <i class="fa-solid fa-vial-circle-check"></i>
                Simulator Transparansi Alokasi Tugas
            </div>
            <h3 class="text-sm font-bold text-ink mb-2">
                Uji Coba Alokasi Permintaan Otomatis
            </h3>
            <p class="text-xs text-metadata mb-4 max-w-2xl">
                        Coba instruksi untuk melihat perkiraan pembagian tugas. Simulasi ini tidak menjalankan model.
            </p>

            <!-- Sample Action Buttons -->
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <span class="text-xs text-slate-500 font-semibold">Coba Skenario:</span>
                <button
                    type="button"
                    onclick="simulateRouting('Kembangkan hipotesis alternatif untuk variabel terikat pada bab 4')"
                    class="px-2.5 py-1 rounded-lg bg-surface border border-rule text-xs font-medium text-ink hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer"
                >
                    <i class="fa-solid fa-brain text-forest mr-1"></i> Evaluasi Hipotesis
                </button>
                <button
                    type="button"
                    onclick="simulateRouting('Perbaiki ejaan kata analisa, sistim, dan jadual')"
                    class="px-2.5 py-1 rounded-lg bg-surface border border-rule text-xs font-medium text-ink hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer"
                >
                    <i class="fa-solid fa-bolt text-forest mr-1"></i> Periksa PUEBI
                </button>
                <button
                    type="button"
                    onclick="simulateRouting('Format daftar pustaka jurnal IEEE dari data kutipan')"
                    class="px-2.5 py-1 rounded-lg bg-surface border border-rule text-xs font-medium text-ink hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer"
                >
                    <i class="fa-solid fa-bolt text-forest mr-1"></i> Format Sitasi IEEE
                </button>
                <button
                    type="button"
                    onclick="simulateRouting('Sintesis hubungan antara teori disrupsi inovasi dengan temuan lapangan')"
                    class="px-2.5 py-1 rounded-lg bg-surface border border-rule text-xs font-medium text-ink hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer"
                >
                    <i class="fa-solid fa-brain text-forest mr-1"></i> Sintesis Teori
                </button>
            </div>

            <!-- Simulator Input & Result -->
            <div class="flex flex-col sm:flex-row items-center gap-3">
                <input
                    type="text"
                    id="simulator-input"
                    placeholder="Ketik instruksi naskah (misal: 'Ringkas bagian kesimpulan')..."
                    class="flex-1 w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-surface text-xs text-ink placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-forest"
                    onkeydown="if(event.key==='Enter') simulateRouting(this.value)"
                />
                <button
                    type="button"
                    onclick="simulateRouting(document.getElementById('simulator-input').value)"
                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600 text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer"
                >
                    <i class="fa-solid fa-play text-[10px]"></i>
                    <span>Analisis Alokasi</span>
                </button>
            </div>

            <!-- Result Box -->
            <div id="simulator-result" class="hidden mt-3 p-4 rounded-xl border text-xs animate-in fade-in">
                <!-- Dynamically populated -->
            </div>
        </div>

    @else
        <!-- Empty State if no active provider -->
        <div class="p-12 rounded-xl bg-surface border border-rule text-center">
            <div class="w-16 h-16 rounded-full bg-paper text-slate-400 flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-server"></i>
            </div>
            <h3 class="text-base font-bold text-ink">Belum Ada Provider Aktif</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1 mb-5">
                Silakan tambahkan atau aktifkan setidaknya satu AI Provider untuk mulai mengonfigurasi personalisasi Frontier dan Worker model.
            </p>
            <a
                href="{{ route('panel.ai-studio.index', ['tab' => 'connections']) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-forest hover:bg-forest-hover text-on-forest text-xs font-semibold transition"
            >
                <i class="fa-solid fa-plus"></i>
                <span>Buka Koneksi Provider</span>
            </a>
        </div>
    @endif

</div>

<!-- Floating Toast Notification Container -->
<div id="toast-personalize" class="fixed bottom-5 right-5 z-50 transform transition-all duration-200 opacity-0 pointer-events-none translate-y-2">
    <div class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-xl border border-slate-700">
        <i class="fa-solid fa-circle-check text-emerald-400"></i>
        <span id="toast-personalize-message">Berhasil disalin!</span>
    </div>
</div>

<!-- Client-side Interactive Search & Selection Logic -->
<script>
    const DEFAULT_FRONTIER_PROMPT = @json(\App\Models\AiProvider::DEFAULT_FRONTIER_SYSTEM_PROMPT);
    const DEFAULT_WORKER_PROMPT = @json(\App\Models\AiProvider::DEFAULT_WORKER_SYSTEM_PROMPT);

    // Toggle Searchable Provider Dropdown
    function togglePersonalizeProviderDropdown() {
        const dropdown = document.getElementById('personalize-provider-dropdown');
        const chevron = document.getElementById('personalize-provider-chevron');
        const trigger = document.getElementById('personalize-provider-search-trigger');
        if (!dropdown) return;

        const isHidden = dropdown.classList.contains('hidden');
        if (isHidden) {
            dropdown.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            const searchInput = document.getElementById('personalize-provider-search-input');
            if (searchInput) {
                searchInput.value = '';
                filterPersonalizeProviders();
                setTimeout(() => searchInput.focus(), 50);
            }
        } else {
            dropdown.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    }

    // Filter providers based on search query
    function filterPersonalizeProviders() {
        const query = (document.getElementById('personalize-provider-search-input')?.value || '').toLowerCase().trim();
        const items = document.querySelectorAll('#personalize-provider-options-list .personalize-provider-option-item');
        const emptyResult = document.getElementById('personalize-provider-empty-result');
        let visibleCount = 0;

        items.forEach(item => {
            const name = (item.getAttribute('data-name') || '').toLowerCase();
            const label = (item.getAttribute('data-label') || '').toLowerCase();
            if (!query || name.includes(query) || label.includes(query)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (emptyResult) {
            if (visibleCount === 0) {
                emptyResult.classList.remove('hidden');
            } else {
                emptyResult.classList.add('hidden');
            }
        }
    }

    // Select provider from dropdown
    function selectPersonalizeProvider(uuid) {
        const select = document.getElementById('personalize-provider-select');
        if (select) {
            select.value = uuid;
        }

        // Navigate to the selected provider page
        const url = new URL(window.location.href);
        url.searchParams.set('provider', uuid);
        window.location.href = url.toString();
    }

    // Frontier Model Searchable Dropdown
    function toggleFrontierModelDropdown() {
        const dropdown = document.getElementById('frontier-model-dropdown');
        const chevron = document.getElementById('frontier-model-chevron');
        const trigger = document.getElementById('frontier-model-search-trigger');
        if (!dropdown) return;

        const isHidden = dropdown.classList.contains('hidden');
        if (isHidden) {
            dropdown.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            const searchInput = document.getElementById('frontier-model-search-input');
            if (searchInput) {
                searchInput.value = '';
                filterFrontierModels();
                setTimeout(() => searchInput.focus(), 50);
            }
        } else {
            dropdown.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    }

    function filterFrontierModels() {
        const query = (document.getElementById('frontier-model-search-input')?.value || '').toLowerCase().trim();
        const items = document.querySelectorAll('#frontier-model-options-list .frontier-model-option-item');
        const emptyResult = document.getElementById('frontier-model-empty-result');
        let visibleCount = 0;

        items.forEach(item => {
            const model = (item.getAttribute('data-model') || '').toLowerCase();
            if (!query || model.includes(query)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (emptyResult) {
            if (visibleCount === 0) {
                emptyResult.classList.remove('hidden');
            } else {
                emptyResult.classList.add('hidden');
            }
        }
    }

    function selectFrontierModel(modelName) {
        const select = document.getElementById('frontier-model-select');
        if (select) {
            select.value = modelName;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const selectedText = document.getElementById('frontier-model-selected-text');
        if (selectedText) {
            selectedText.innerHTML = `
                <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                <span class="truncate">${escapeHtml(modelName)}</span>
            `;
        }

        // Update Matrix displays
        const m1 = document.getElementById('matrix-frontier-model-1');
        const m2 = document.getElementById('matrix-frontier-model-2');
        if (m1) m1.textContent = modelName;
        if (m2) m2.textContent = modelName;

        // Update test runner frontier model labels
        document.querySelectorAll('.test-runner-model-label-frontier').forEach(el => {
            el.textContent = modelName;
        });

        // Highlight active item
        document.querySelectorAll('#frontier-model-options-list .frontier-model-option-item').forEach(item => {
            const isActive = item.getAttribute('data-model') === modelName;
            item.classList.toggle('bg-purple-50', isActive);
            item.classList.toggle('dark:bg-purple-950/60', isActive);
            item.classList.toggle('font-bold', isActive);
            item.classList.toggle('text-purple-900', isActive);
            item.classList.toggle('dark:text-purple-200', isActive);
        });

        toggleFrontierModelDropdown();
    }

    // Worker Model Searchable Dropdown
    function toggleWorkerModelDropdown() {
        const dropdown = document.getElementById('worker-model-dropdown');
        const chevron = document.getElementById('worker-model-chevron');
        const trigger = document.getElementById('worker-model-search-trigger');
        if (!dropdown) return;

        const isHidden = dropdown.classList.contains('hidden');
        if (isHidden) {
            dropdown.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            const searchInput = document.getElementById('worker-model-search-input');
            if (searchInput) {
                searchInput.value = '';
                filterWorkerModels();
                setTimeout(() => searchInput.focus(), 50);
            }
        } else {
            dropdown.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    }

    function filterWorkerModels() {
        const query = (document.getElementById('worker-model-search-input')?.value || '').toLowerCase().trim();
        const items = document.querySelectorAll('#worker-model-options-list .worker-model-option-item');
        const emptyResult = document.getElementById('worker-model-empty-result');
        let visibleCount = 0;

        items.forEach(item => {
            const model = (item.getAttribute('data-model') || '').toLowerCase();
            if (!query || model.includes(query)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (emptyResult) {
            if (visibleCount === 0) {
                emptyResult.classList.remove('hidden');
            } else {
                emptyResult.classList.add('hidden');
            }
        }
    }

    function selectWorkerModel(modelName) {
        const select = document.getElementById('worker-model-select');
        if (select) {
            select.value = modelName;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const selectedText = document.getElementById('worker-model-selected-text');
        if (selectedText) {
            selectedText.innerHTML = `
                <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                <span class="truncate">${escapeHtml(modelName)}</span>
            `;
        }

        // Update Matrix displays
        const m1 = document.getElementById('matrix-worker-model-1');
        const m2 = document.getElementById('matrix-worker-model-2');
        const m3 = document.getElementById('matrix-worker-model-3');
        if (m1) m1.textContent = modelName;
        if (m2) m2.textContent = modelName;
        if (m3) m3.textContent = modelName;

        // Update test runner worker model labels
        document.querySelectorAll('.test-runner-model-label-worker').forEach(el => {
            el.textContent = modelName;
        });

        // Highlight active item
        document.querySelectorAll('#worker-model-options-list .worker-model-option-item').forEach(item => {
            const isActive = item.getAttribute('data-model') === modelName;
            item.classList.toggle('bg-emerald-50', isActive);
            item.classList.toggle('dark:bg-emerald-950/60', isActive);
            item.classList.toggle('font-bold', isActive);
            item.classList.toggle('text-emerald-900', isActive);
            item.classList.toggle('dark:text-emerald-200', isActive);
        });

        toggleWorkerModelDropdown();
    }

    // Toggle Expandable Prompt Detail in Matrix
    function toggleRowPromptDetail(id) {
        const row = document.getElementById('matrix-prompt-detail-' + id);
        const chevron = document.getElementById('chevron-prompt-' + id);
        const btn = document.getElementById('btn-inspect-prompt-' + id);
        if (!row) return;

        const isHidden = row.classList.contains('hidden');
        if (isHidden) {
            row.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
            if (btn) btn.setAttribute('aria-expanded', 'true');
        } else {
            row.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    }

    // Copy to clipboard helper with toast
    function copyPromptText(textareaId, label) {
        const el = document.getElementById(textareaId);
        if (!el) return;
        copyRawText(el.value, label);
    }

    function copyElementText(elementId, label) {
        const el = document.getElementById(elementId);
        if (!el) return;
        copyRawText(el.innerText || el.textContent, label);
    }

    function formatMarkdown(text) {
        if (!text) return '';
        if (window.marked && typeof window.marked.parse === 'function') {
            try {
                return window.marked.parse(text);
            } catch (e) {
                console.warn('Marked parse error, using fallback:', e);
            }
        }
        let html = escapeHtml(text);
        html = html.replace(/```([a-z0-9_-]*)\n?([\s\S]*?)```/g, '<pre class="p-2.5 rounded bg-slate-900 text-slate-100 overflow-x-auto my-2 text-xs font-mono"><code class="language-$1">$2</code></pre>');
        html = html.replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded bg-paper text-forest font-mono text-[11px]">$1</code>');
        html = html.replace(/^### (.*$)/gim, '<h3 class="text-xs font-bold text-ink mt-2 mb-1">$1</h3>');
        html = html.replace(/^## (.*$)/gim, '<h2 class="text-sm font-bold text-ink mt-2 mb-1">$1</h2>');
        html = html.replace(/^# (.*$)/gim, '<h1 class="text-base font-bold text-ink mt-2 mb-1">$1</h1>');
        html = html.replace(/^\> (.*$)/gim, '<blockquote class="border-l-2 border-slate-400 pl-2 italic text-metadata my-1">$1</blockquote>');
        html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/__(.*?)__/g, '<strong>$1</strong>');
        html = html.replace(/\*(.*?)\*/g, '<em>$1</em>');
        html = html.replace(/_([^_]+)_/g, '<em>$1</em>');
        html = html.replace(/^\s*[-*]\s+(.*$)/gim, '<li class="ml-4 list-disc">$1</li>');
        html = html.replace(/^\s*\d+\.\s+(.*$)/gim, '<li class="ml-4 list-decimal">$1</li>');
        html = html.replace(/\n\n+/g, '</p><p class="mt-1.5">');
        html = html.replace(/\n/g, '<br>');
        return '<p>' + html + '</p>';
    }

    // Save Customized Blueprint Prompt for a specific flow
    async function saveFlowBlueprint(flowId) {
        const textarea = document.getElementById('textarea-blueprint-' + flowId);
        const providerUuid = document.getElementById('input-provider-uuid')?.value;
        const btn = document.getElementById('btn-save-blueprint-' + flowId);
        const feedback = document.getElementById('feedback-blueprint-' + flowId);

        if (!textarea || !providerUuid) {
            showToastNotification('Gagal: Provider atau form input tidak valid.');
            return;
        }

        const originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route("panel.ai-studio.personalize.blueprint.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    provider_uuid: providerUuid,
                    flow_id: flowId,
                    prompt_blueprint: textarea.value,
                    action: 'save'
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                showToastNotification(data.message || 'Blueprint prompt berhasil disimpan!');
                const badge = document.getElementById('badge-status-' + flowId);
                if (badge) {
                    if (data.is_customized) {
                        badge.innerHTML = `<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-tint text-forest border border-rule flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-forest"></span> Terkustomisasi
                        </span>`;
                    } else {
                        badge.innerHTML = `<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-rule">
                            Default Sistem
                        </span>`;
                    }
                }
                if (feedback) {
                    feedback.textContent = 'Tersimpan';
                    feedback.className = 'text-xs font-semibold text-forest';
                    setTimeout(() => { feedback.textContent = ''; }, 3500);
                }
            } else {
                showToastNotification('Gagal menyimpan: ' + (data.message || 'Terjadi kesalahan'));
                if (feedback) {
                    feedback.textContent = data.message || 'Gagal menyimpan';
                    feedback.className = 'text-xs font-semibold text-rose-500';
                }
            }
        } catch (err) {
            console.error('Error saving blueprint:', err);
            showToastNotification('Terjadi kesalahan jaringan.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            }
        }
    }

    // Reset Flow Blueprint Prompt to System Default
    async function resetFlowBlueprint(flowId) {
        if (!confirm('Kembalikan blueprint prompt ini ke setelan bawaan sistem?')) {
            return;
        }

        const textarea = document.getElementById('textarea-blueprint-' + flowId);
        const providerUuid = document.getElementById('input-provider-uuid')?.value;
        const btn = document.getElementById('btn-reset-blueprint-' + flowId);
        const feedback = document.getElementById('feedback-blueprint-' + flowId);

        if (!textarea || !providerUuid) return;

        const originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mereset...';
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route("panel.ai-studio.personalize.blueprint.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    provider_uuid: providerUuid,
                    flow_id: flowId,
                    action: 'reset'
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                textarea.value = data.prompt_blueprint || textarea.dataset.default || '';
                showToastNotification(data.message || 'Blueprint dikembalikan ke bawaan sistem.');
                const badge = document.getElementById('badge-status-' + flowId);
                if (badge) {
                    badge.innerHTML = `<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-rule">
                        Default Sistem
                    </span>`;
                }
                if (feedback) {
                    feedback.textContent = 'Direset ke default';
                    feedback.className = 'text-xs font-semibold text-slate-500';
                    setTimeout(() => { feedback.textContent = ''; }, 3500);
                }
            } else {
                showToastNotification('Gagal reset: ' + (data.message || 'Terjadi kesalahan'));
            }
        } catch (err) {
            console.error('Error resetting blueprint:', err);
            showToastNotification('Terjadi kesalahan jaringan.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            }
        }
    }

    // Direct Live Test of Flow Blueprint Prompt (Adapts to Frontier or Worker role)
    async function testFlowBlueprint(flowId) {
        const textarea = document.getElementById('textarea-blueprint-' + flowId);
        const inputPayload = document.getElementById('test-input-' + flowId);
        const providerUuid = document.getElementById('input-provider-uuid')?.value;
        const btn = document.getElementById('btn-run-test-' + flowId);
        const resultWrapper = document.getElementById('test-result-wrapper-' + flowId);
        const outputFormatted = document.getElementById('test-output-formatted-' + flowId);
        const metaModel = document.getElementById('test-meta-model-' + flowId);
        const metaLatency = document.getElementById('test-meta-latency-' + flowId);
        const metaTokens = document.getElementById('test-meta-tokens-' + flowId);
        const metaTime = document.getElementById('test-meta-time-' + flowId);

        if (!textarea || !providerUuid) {
            showToastNotification('Provider atau blueprint tidak valid.');
            return;
        }

        const frontierFlows = ['brainstorming', 'elaborate'];
        const isFrontier = frontierFlows.includes(flowId);
        const activeModel = isFrontier
            ? (document.getElementById('frontier-model-select')?.value || '')
            : (document.getElementById('worker-model-select')?.value || '');

        const originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-[10px]"></i> Menguji (${isFrontier ? 'Frontier' : 'Worker'})...`;
        }

        if (resultWrapper) {
            resultWrapper.classList.remove('hidden');
        }
        if (outputFormatted) {
            outputFormatted.innerHTML = `
                <div class="flex items-center gap-2 text-slate-400 py-3 italic">
                    <i class="fa-solid fa-circle-notch fa-spin text-forest"></i>
                    <span>Menghubungi model ${escapeHtml(activeModel)} (${isFrontier ? 'Frontier' : 'Worker'})...</span>
                </div>
            `;
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route("panel.ai-studio.personalize.blueprint.test") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    provider_uuid: providerUuid,
                    flow_id: flowId,
                    input_payload: inputPayload ? inputPayload.value : '',
                    prompt_blueprint: textarea.value,
                    override_model: activeModel
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (metaModel) metaModel.textContent = `${data.model_used} (${data.role})`;
                if (metaLatency) metaLatency.textContent = `${data.latency_ms} ms`;
                if (metaTokens) metaTokens.textContent = `Token: ${data.usage?.total_tokens || '-'}`;
                if (metaTime) metaTime.textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

                if (outputFormatted) {
                    outputFormatted.innerHTML = data.formatted_content || formatMarkdown(data.content || '');
                }

                showToastNotification(`Uji blueprint berhasil dieksekusi (${data.latency_ms} ms)`);
            } else {
                if (outputFormatted) {
                    outputFormatted.innerHTML = `
                        <div class="p-3 rounded-lg bg-annotation border border-rule text-editorial">
                            <strong>Gagal Uji Model:</strong> ${escapeHtml(data.message || 'Terjadi kesalahan saat memanggil model')}
                        </div>
                    `;
                }
                showToastNotification('Uji blueprint gagal: ' + (data.message || 'Error'));
            }
        } catch (err) {
            console.error('Test execution error:', err);
            if (outputFormatted) {
                outputFormatted.innerHTML = `
                    <div class="p-3 rounded-lg bg-annotation border border-rule text-editorial">
                        <strong>Error Jaringan:</strong> Gagal menghubungi server atau batas waktu berakhir.
                    </div>
                `;
            }
            showToastNotification('Terjadi kesalahan koneksi saat pengujian.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            }
        }
    }

    function copyRawText(text, label) {
        if (!text) return;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                showToastNotification(`${label} berhasil disalin ke papan klip!`);
            }).catch(() => {
                fallbackCopy(text, label);
            });
        } else {
            fallbackCopy(text, label);
        }
    }

    function fallbackCopy(text, label) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.opacity = '0';
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showToastNotification(`${label} berhasil disalin ke papan klip!`);
        } catch (err) {
            alert('Gagal menyalin teks secara otomatis.');
        }
        document.body.removeChild(textArea);
    }

    function showToastNotification(message) {
        const toast = document.getElementById('toast-personalize');
        const text = document.getElementById('toast-personalize-message');
        if (!toast || !text) return;

        text.textContent = message;
        toast.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-2');
        toast.classList.add('opacity-100', 'translate-y-0');

        setTimeout(() => {
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'pointer-events-none', 'translate-y-2');
        }, 3000);
    }

    function resetPromptToDefault(role) {
        if (role === 'frontier') {
            const input = document.getElementById('frontier-system-prompt-input');
            if (input) {
                input.value = DEFAULT_FRONTIER_PROMPT;
                showToastNotification('System Prompt Frontier dikembalikan ke bawaan.');
            }
        } else if (role === 'worker') {
            const input = document.getElementById('worker-system-prompt-input');
            if (input) {
                input.value = DEFAULT_WORKER_PROMPT;
                showToastNotification('System Prompt Worker dikembalikan ke bawaan.');
            }
        }
    }

    // Dynamic asynchronous model loader
    async function loadProviderModelsAsync(uuid) {
        try {
            const res = await fetch(`/panel/ai-studio/providers/${uuid}/models`);
            if (!res.ok) return;
            const data = await res.json();

            const inputUuid = document.getElementById('input-provider-uuid');
            if (inputUuid) inputUuid.value = data.uuid;

            const frontierSelect = document.getElementById('frontier-model-select');
            const workerSelect = document.getElementById('worker-model-select');
            const frontierList = document.getElementById('frontier-model-options-list');
            const workerList = document.getElementById('worker-model-options-list');

            if (frontierSelect && workerSelect && Array.isArray(data.models)) {
                frontierSelect.innerHTML = '';
                workerSelect.innerHTML = '';
                if (frontierList) frontierList.innerHTML = '';
                if (workerList) workerList.innerHTML = '';

                data.models.forEach(m => {
                    const optF = document.createElement('option');
                    optF.value = m;
                    optF.textContent = m + (m === data.frontier_model ? ' (Saat Ini)' : '');
                    if (m === data.frontier_model) optF.selected = true;
                    frontierSelect.appendChild(optF);

                    const optW = document.createElement('option');
                    optW.value = m;
                    optW.textContent = m + (m === data.worker_model ? ' (Saat Ini)' : '');
                    if (m === data.worker_model) optW.selected = true;
                    workerSelect.appendChild(optW);

                    if (frontierList) {
                        const liF = document.createElement('li');
                        liF.className = `frontier-model-option-item p-2.5 rounded-lg hover:bg-tint cursor-pointer flex items-center justify-between transition-colors ${m === data.frontier_model ? 'bg-tint font-bold text-forest' : 'text-ink'}`;
                        liF.setAttribute('data-model', m);
                        liF.setAttribute('role', 'option');
                        liF.onclick = () => selectFrontierModel(m);
                        liF.innerHTML = `
                            <div class="flex items-center gap-2 truncate">
                                <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                <span class="frontier-option-model-name truncate">${escapeHtml(m)}</span>
                            </div>
                            ${m === data.frontier_model ? '<span class="text-[10px] px-1.5 py-0.2 rounded font-sans font-bold bg-tint text-forest">Aktif</span>' : ''}
                        `;
                        frontierList.appendChild(liF);
                    }

                    if (workerList) {
                        const liW = document.createElement('li');
                        liW.className = `worker-model-option-item p-2.5 rounded-lg hover:bg-tint cursor-pointer flex items-center justify-between transition-colors ${m === data.worker_model ? 'bg-tint font-bold text-forest' : 'text-ink'}`;
                        liW.setAttribute('data-model', m);
                        liW.setAttribute('role', 'option');
                        liW.onclick = () => selectWorkerModel(m);
                        liW.innerHTML = `
                            <div class="flex items-center gap-2 truncate">
                                <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                <span class="worker-option-model-name truncate">${escapeHtml(m)}</span>
                            </div>
                            ${m === data.worker_model ? '<span class="text-[10px] px-1.5 py-0.2 rounded font-sans font-bold bg-tint text-forest">Aktif</span>' : ''}
                        `;
                        workerList.appendChild(liW);
                    }
                });

                const frontierText = document.getElementById('frontier-model-selected-text');
                if (frontierText && data.frontier_model) {
                    frontierText.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                        <span class="truncate">${escapeHtml(data.frontier_model)}</span>
                    `;
                    document.querySelectorAll('.test-runner-model-label-frontier').forEach(el => {
                        el.textContent = data.frontier_model;
                    });
                }

                const workerText = document.getElementById('worker-model-selected-text');
                if (workerText && data.worker_model) {
                    workerText.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                        <span class="truncate">${escapeHtml(data.worker_model)}</span>
                    `;
                    document.querySelectorAll('.test-runner-model-label-worker').forEach(el => {
                        el.textContent = data.worker_model;
                    });
                }

                if (data.frontier_system_prompt) {
                    const fPromptEl = document.getElementById('frontier-system-prompt-input');
                    if (fPromptEl) fPromptEl.value = data.frontier_system_prompt;
                }

                if (data.worker_system_prompt) {
                    const wPromptEl = document.getElementById('worker-system-prompt-input');
                    if (wPromptEl) wPromptEl.value = data.worker_system_prompt;
                }
            }
        } catch (e) {
            console.error('Failed to load provider models async', e);
        }
    }

    // Close dropdowns on outside click
    document.addEventListener('click', function(e) {
        // Provider Dropdown
        const wrapper = document.getElementById('personalize-provider-searchable-wrapper');
        const dropdown = document.getElementById('personalize-provider-dropdown');
        const chevron = document.getElementById('personalize-provider-chevron');
        const trigger = document.getElementById('personalize-provider-search-trigger');
        if (wrapper && !wrapper.contains(e.target) && dropdown && !dropdown.classList.contains('hidden')) {
            dropdown.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }

        // Frontier Model Dropdown
        const frontierWrapper = document.getElementById('frontier-model-searchable-wrapper');
        const frontierDropdown = document.getElementById('frontier-model-dropdown');
        const frontierChevron = document.getElementById('frontier-model-chevron');
        const frontierTrigger = document.getElementById('frontier-model-search-trigger');
        if (frontierWrapper && !frontierWrapper.contains(e.target) && frontierDropdown && !frontierDropdown.classList.contains('hidden')) {
            frontierDropdown.classList.add('hidden');
            if (frontierChevron) frontierChevron.classList.remove('rotate-180');
            if (frontierTrigger) frontierTrigger.setAttribute('aria-expanded', 'false');
        }

        // Worker Model Dropdown
        const workerWrapper = document.getElementById('worker-model-searchable-wrapper');
        const workerDropdown = document.getElementById('worker-model-dropdown');
        const workerChevron = document.getElementById('worker-model-chevron');
        const workerTrigger = document.getElementById('worker-model-search-trigger');
        if (workerWrapper && !workerWrapper.contains(e.target) && workerDropdown && !workerDropdown.classList.contains('hidden')) {
            workerDropdown.classList.add('hidden');
            if (workerChevron) workerChevron.classList.remove('rotate-180');
            if (workerTrigger) workerTrigger.setAttribute('aria-expanded', 'false');
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            ['personalize-provider', 'frontier-model', 'worker-model'].forEach(prefix => {
                const dropdown = document.getElementById(prefix + '-dropdown');
                const chevron = document.getElementById(prefix + '-chevron');
                const trigger = document.getElementById(prefix + '-search-trigger');
                if (dropdown && !dropdown.classList.contains('hidden')) {
                    dropdown.classList.add('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });

    // Interactive Dispatch Simulator with Prompt Blueprint Transparency
    function simulateRouting(query) {
        if (!query || !query.trim()) return;
        document.getElementById('simulator-input').value = query;

        const q = query.toLowerCase();
        const frontierKeywords = ['hipotesis', 'teori', 'sintesis', 'brainstorm', 'kritis', 'analisis', 'bab', 'metode', 'argumen', 'kerangka', 'evaluasi', 'rekomendasi'];
        const isFrontier = frontierKeywords.some(kw => q.includes(kw));

        const frontierSelect = document.getElementById('frontier-model-select');
        const workerSelect = document.getElementById('worker-model-select');
        const frontierModel = frontierSelect ? frontierSelect.value : 'Frontier Model';
        const workerModel = workerSelect ? workerSelect.value : 'Worker Model';

        const resultBox = document.getElementById('simulator-result');
        resultBox.classList.remove('hidden');

        if (isFrontier) {
            resultBox.className = 'mt-3 p-4 rounded-xl border bg-tint border-rule text-forest animate-in fade-in space-y-2';
            resultBox.innerHTML = `
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-tint text-forest flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-brain"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-xs uppercase px-2 py-0.5 rounded bg-tint text-forest">
                                Dialihkan ke: Frontier Model
                            </span>
                            <span class="font-mono text-xs font-bold text-forest">
                                (${escapeHtml(frontierModel)})
                            </span>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-tint font-semibold text-forest">
                            Simulasi alokasi
                            </span>
                        </div>
                        <p class="text-xs text-forest mt-1 leading-relaxed">
                            Tugas ini membutuhkan analisis. Model yang dipilih untuk tugas tersebut adalah <strong>${escapeHtml(frontierModel)}</strong>.
                        </p>
                    </div>
                </div>
            `;
        } else {
            resultBox.className = 'mt-3 p-4 rounded-xl border bg-tint border-rule text-forest animate-in fade-in space-y-2';
            resultBox.innerHTML = `
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-tint text-forest flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bolt-lightning"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-xs uppercase px-2 py-0.5 rounded bg-tint text-forest">
                                Dialihkan ke: Worker Model
                            </span>
                            <span class="font-mono text-xs font-bold text-forest">
                                (${escapeHtml(workerModel)})
                            </span>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-tint font-semibold text-forest">
                            Simulasi alokasi
                            </span>
                        </div>
                        <p class="text-xs text-forest mt-1 leading-relaxed">
                            Tugas ini berkaitan dengan penyuntingan. Model yang dipilih adalah <strong>${escapeHtml(workerModel)}</strong>.
                        </p>
                    </div>
                </div>
            `;
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
</script>
@endsection
