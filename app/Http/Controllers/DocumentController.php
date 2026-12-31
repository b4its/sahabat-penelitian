<?php

namespace App\Http\Controllers;

use App\Services\AiUsageMode;

use App\Models\AiProvider;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\AiService;
use App\Services\AiStudioService;
use App\Services\CitationService;
use App\Services\CollaborationService;
use App\Services\DocumentModelService;
use App\Services\DocumentProtectionService;
use App\Services\DocumentReviewService;
use App\Services\DocumentService;
use App\Services\DocumentTransactionService;
use App\Services\MailMergeService;
use App\Services\ProofingService;
use App\Services\TocService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected AiService $aiService,
        protected CitationService $citationService,
        protected TocService $tocService,
        protected DocumentModelService $documentModelService = new DocumentModelService,
        protected DocumentTransactionService $documentTransactionService = new DocumentTransactionService,
        protected DocumentReviewService $documentReviewService = new DocumentReviewService,
        protected CollaborationService $collaborationService = new CollaborationService,
        protected ProofingService $proofingService = new ProofingService,
        protected MailMergeService $mailMergeService = new MailMergeService,
        protected DocumentProtectionService $protectionService = new DocumentProtectionService,
        protected ?AiStudioService $aiStudioService = null,
    ) {
        $this->aiStudioService = $aiStudioService ?? new AiStudioService;
    }

    /**
     * Display the modern interactive landing page for "Sahabat Penelitian".
     */
    public function landing(): View
    {
        return view('landing');
    }

    /**
     * Display the document modification editor view.
     */
    public function index(Request $request): View
    {
        $defaultTitle = 'Rencana Proyek Penelitian 2026.docx';

        $defaultContent = <<<'HTML'
<h1>Rencana Proyek Penelitian 2026</h1>
<p class="lead">Panduan komprehensif implementasi teknologi berbasis naskah dan penyelarasan format dokumen otomatis.</p>
<hr />
<h2>1. Pendahuluan & Latar Belakang</h2>
<p>Dalam era komputasi modern, pengelolaan berkas dokumen teks sering kali menghadapi tantangan fragmentasi format antar aplikasi perkantoran konvensional seperti <strong>Microsoft Word</strong>, <strong>Google Documents</strong>, dan platform kreatif berbasis AI seperti <strong>Xishie Studio</strong>. Integrasi sistem ini bertujuan untuk menyatukan kenyamanan visual, presisi tata letak kertas A4, serta kecerdasan asistensi penulisan ke dalam satu ruang kerja tunggal.</p>
<p>Dokumen ini dimuat secara otomatis dari berkas lokal, di mana struktur paragraf, tabel, gaya tipografi, dan hierarki judul disesuaikan secara instan tanpa kehilangan integritas data.</p>

<h2>2. Metodologi & Matriks Pengujian</h2>
<p>Berikut adalah tabel ringkasan matriks kompatibilitas format yang didukung oleh editor:</p>
<table class="w-full">
    <thead>
        <tr>
            <th>Format File</th>
            <th>Ekstensi</th>
            <th>Penyesuaian Otomatis</th>
            <th>Status Uji</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Microsoft Word</strong></td>
            <td><code>.docx</code>, <code>.doc</code></td>
            <td>Struktur paragraf, heading, tabel & gambar</td>
            <td><span class="text-emerald-600 font-semibold">Tervalidasi</span></td>
        </tr>
        <tr>
            <td><strong>Markdown</strong></td>
            <td><code>.md</code>, <code>.markdown</code></td>
            <td>Sintaks heading, blok kutipan, format inline</td>
            <td><span class="text-emerald-600 font-semibold">Tervalidasi</span></td>
        </tr>
        <tr>
            <td><strong>HyperText Markup</strong></td>
            <td><code>.html</code>, <code>.htm</code></td>
            <td>Sanitasi keamanan XSS & preservasi styling</td>
            <td><span class="text-emerald-600 font-semibold">Tervalidasi</span></td>
        </tr>
        <tr>
            <td><strong>Plain Text</strong></td>
            <td><code>.txt</code></td>
            <td>Normalisasi jarak baris dan indentasi</td>
            <td><span class="text-emerald-600 font-semibold">Tervalidasi</span></td>
        </tr>
    </tbody>
</table>

<h2>3. Fitur Utama & Konsep Desain</h2>
<ul>
    <li><strong>Ribbon Toolbar Microsoft Word</strong>: Pengaturan font, ukuran, warna sorot, indentasi, alignment, hingga pembuatan tabel interaktif.</li>
    <li><strong>Kenyamanan Google Documents</strong>: Judul naskah inline-editable, menu bubble instan saat menyorot teks, dan navigasi outline otomatis.</li>
    <li><strong>Asisten AI Xishie Studio</strong>: Fitur lanjut penulisan, perluas narasi, parafrase multi-gaya, koreksi ejaan PUEBI, serta tanya jawab terhadap naskah.</li>
</ul>

<blockquote>
    "Teknologi terbaik adalah teknologi yang menyederhanakan alur kerja manusia, menghapus friksi format, dan membuka potensi kreativitas tanpa batas."
</blockquote>

<h2>4. Kesimpulan & Rekomendasi</h2>
<p>Sistem ini memberikan fleksibilitas penuh bagi pengguna untuk memuat dokumen lokal dalam format apa pun, memodifikasinya dengan presisi tinggi, dan mengekspornya kembali dalam bentuk Word (.docx), PDF cetak, Markdown, maupun berkas mandiri lainnya.</p>
HTML;

        if (! $request->boolean('demo')) {
            $defaultTitle = 'Document1';
            $defaultContent = '<p><br></p>';
        }

        $activeDoc = null;
        if ($request->filled('doc')) {
            $doc = Document::where('uuid', $request->query('doc'))->first();
            if ($doc) {
                $activeDoc = $doc;
                $defaultTitle = $doc->title;
                $defaultContent = $doc->content_html ?: '<p><br></p>';
            }
        }

        $stats = $this->documentService->calculateStats($defaultContent);

        $this->aiStudioService->ensureDefaultProvidersExist();
        $aiProviders = AiProvider::active()->latest()->get();

        $programDocuments = Document::latest('updated_at')
            ->select(['id', 'uuid', 'title', 'restricted_mode', 'created_at', 'updated_at'])
            ->get();

        return view('editor', [
            'initialTitle' => $defaultTitle,
            'initialContent' => $defaultContent,
            'initialStats' => $stats,
            'aiProviders' => $aiProviders,
            'programDocuments' => $programDocuments,
            'activeDoc' => $activeDoc,
            'isNew' => $request->has('new') || $request->has('imported'),
        ]);
    }

    /**
     * Import a local document (file upload or raw content) and adapt format.
     */
    public function import(Request $request): JsonResponse
    {
        if ($request->filled('doc_uuid')) {
            return $this->importLocalToDocument($request, $request->input('doc_uuid'));
        }

        if ($request->boolean('save_to_program')) {
            return $this->importNewDocument($request);
        }

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'max:20480'], // max 20MB
            ]);

            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $result = $this->documentService->parseFile($file, $originalName);

            return response()->json($result);
        }

        if ($request->filled('raw_content')) {
            $request->validate([
                'raw_content' => ['required', 'string'],
                'filename' => ['nullable', 'string', 'max:255'],
            ]);

            $filename = $request->input('filename', 'dokumen_impor.txt');
            $result = $this->documentService->parseFile($request->input('raw_content'), $filename);

            return response()->json($result);
        }

        return response()->json([
            'success' => false,
            'message' => 'Berkas atau konten tidak ditemukan untuk diimpor.',
        ], 422);
    }

    /**
     * Import a local manuscript file directly into an existing document,
     * persisting content, structure, versions, and audit trail into the program database.
     */
    public function importLocalToDocument(Request $request, string $uuid): JsonResponse
    {
        $document = Document::where('uuid', $uuid)->firstOrFail();

        $originalName = 'dokumen_lokal.docx';
        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'max:20480'],
            ]);
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $result = $this->documentService->parseFile($file, $originalName);
        } elseif ($request->filled('raw_content') || $request->filled('content_html')) {
            $content = $request->input('content_html', $request->input('raw_content'));
            $originalName = $request->input('filename', 'dokumen_lokal.txt');
            $result = $this->documentService->parseFile($content, $originalName);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Berkas atau konten lokal tidak ditemukan untuk diimpor.',
            ], 422);
        }

        $title = $request->input('title') ?: ($result['title'] ?? pathinfo($originalName, PATHINFO_FILENAME));
        $contentHtml = $result['content_html'] ?? '<p>Konten naskah berhasil diimpor.</p>';
        $modelJson = $this->documentModelService->htmlToModel($contentHtml, $title);

        $newVersionNumber = $document->current_version + 1;

        $document->update([
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'current_version' => $newVersionNumber,
        ]);

        // Create new snapshot version in program database
        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => $newVersionNumber,
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'author' => 'Dr. Peneliti (Penulis Utama)',
            'change_summary' => "Impor naskah dari komputer lokal: {$originalName}",
        ]);

        // Create audit event in program database
        AuditEvent::create([
            'document_id' => $document->id,
            'event_type' => 'document_imported',
            'actor' => 'Dr. Peneliti',
            'details' => [
                'source' => 'local_import',
                'original_name' => $originalName,
                'version' => $newVersionNumber,
                'format' => $result['format'] ?? null,
                'stats' => $result['stats'] ?? null,
                'headings_count' => count($result['headings'] ?? []),
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Naskah \"{$title}\" dari komputer lokal berhasil diimpor dan disimpan ke dalam sistem program.",
            'document' => $document->fresh(['versions']),
            'version' => $version,
            'title' => $title,
            'content_html' => $contentHtml,
            'format' => $result['format'] ?? null,
            'stats' => $result['stats'] ?? null,
            'headings' => $result['headings'] ?? [],
            'header_text' => $result['header_text'] ?? '',
            'footer_text' => $result['footer_text'] ?? '',
            'different_first_page' => $result['different_first_page'] ?? false,
            'default_font_family' => $result['default_font_family'] ?? null,
            'page_setup' => $result['page_setup'] ?? null,
        ]);
    }

    /**
     * Import a local manuscript file to create a brand new document in the program database.
     */
    public function importNewDocument(Request $request): JsonResponse
    {
        $originalName = 'dokumen_baru.docx';
        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'max:20480'],
            ]);
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $result = $this->documentService->parseFile($file, $originalName);
        } elseif ($request->filled('raw_content') || $request->filled('content_html')) {
            $content = $request->input('content_html', $request->input('raw_content'));
            $originalName = $request->input('filename', 'dokumen_baru.txt');
            $result = $this->documentService->parseFile($content, $originalName);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Berkas atau konten lokal tidak ditemukan untuk diimpor.',
            ], 422);
        }

        $title = $request->input('title') ?: ($result['title'] ?? pathinfo($originalName, PATHINFO_FILENAME));
        $contentHtml = $result['content_html'] ?? '<p>Konten naskah berhasil diimpor.</p>';
        $modelJson = $this->documentModelService->htmlToModel($contentHtml, $title);
        $restrictedMode = $request->input('restricted_mode', 'none');

        $document = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'restricted_mode' => $restrictedMode,
            'current_version' => 1,
        ]);

        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'author' => 'Dr. Peneliti (Penulis Utama)',
            'change_summary' => "Impor naskah awal dari komputer lokal: {$originalName}",
        ]);

        AuditEvent::create([
            'document_id' => $document->id,
            'event_type' => 'document_created',
            'actor' => 'Dr. Peneliti',
            'details' => [
                'source' => 'local_import',
                'original_name' => $originalName,
                'format' => $result['format'] ?? null,
                'stats' => $result['stats'] ?? null,
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Naskah \"{$title}\" dari komputer lokal berhasil dimasukkan ke sistem program.",
            'document' => $document->load('versions'),
            'version' => $version,
            'redirect_url' => url("/editor?doc={$document->uuid}&imported=1"),
            'title' => $title,
            'content_html' => $contentHtml,
            'format' => $result['format'] ?? null,
            'stats' => $result['stats'] ?? null,
            'headings' => $result['headings'] ?? [],
            'header_text' => $result['header_text'] ?? '',
            'footer_text' => $result['footer_text'] ?? '',
        ], 201);
    }

    /**
     * Export document into specified format.
     */
    public function export(Request $request): Response|JsonResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'format' => ['required', 'string', 'in:docx,doc,html,htm,markdown,md,txt,text,json'],
            'header_text' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'page_number_format' => ['nullable', 'string', 'max:24'],
        ]);

        $title = $request->input('title');
        $content = $request->input('content');
        $format = $request->input('format');
        $headerText = $request->input('header_text');
        $footerText = $request->input('footer_text');

        $layoutOptions = [
            'page_number_format' => $request->input('page_number_format'),
            'paper_size' => $request->input('paper_size'),
            'width_mm' => $request->input('width_mm'),
            'height_mm' => $request->input('height_mm'),
            'orientation' => $request->input('orientation'),
            'margin_preset' => $request->input('margin_preset'),
            'margins' => $request->input('margins'),
            'line_spacing' => $request->input('line_spacing'),
            'paragraph_spacing' => $request->input('paragraph_spacing'),
            'paragraph_indent' => $request->input('paragraph_indent'),
            'vertical_align' => $request->input('vertical_align'),
            'columns' => $request->input('columns'),
            'hyphenation' => $request->input('hyphenation'),
            'tab_stops' => $request->input('tab_stops'),
            'default_tab_stop' => $request->input('default_tab_stop'),
            'multiple_pages' => $request->input('multiple_pages'),
            'watermark' => $request->input('watermark'),
            'page_color' => $request->input('page_color'),
            'page_border' => $request->input('page_border'),
            'line_numbers' => $request->input('line_numbers'),
        ];

        $exported = $this->documentService->exportDocument($title, $content, $format, $headerText, $footerText, $layoutOptions);

        return response($exported['content'], 200, [
            'Content-Type' => $exported['mime'],
            'Content-Disposition' => "attachment; filename=\"{$exported['filename']}\"",
            'X-Document-Title' => rawurlencode($title),
            'X-Document-Format' => $format,
        ]);
    }

    /**
     * Process Xishie Studio AI Assistant request.
     */
    public function aiAssistant(Request $request): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:continue,elaborate,rewrite,grammar,summarize,brainstorm,chat'],
            'selection' => ['nullable', 'string'],
            'context' => ['nullable', 'string'],
            'prompt' => ['nullable', 'string'],
            'style' => ['nullable', 'string', 'in:academic,formal,creative,concise,persuasive'],
            'provider' => ['nullable', 'string'],
            'provider_uuid' => ['nullable', 'string'],
        ]);

        $action = $request->input('action');
        $selection = (string) $request->input('selection');
        $context = (string) $request->input('context');
        $prompt = (string) $request->input('prompt');
        $style = $request->input('style') ?? 'formal';
        $providerUuid = $request->input('provider', $request->input('provider_uuid'));

        $provider = null;
        if (! empty($providerUuid)) {
            $provider = AiProvider::active()->where('uuid', $providerUuid)->first();
            if (! $provider) {
                return response()->json(['success' => false, 'message' => 'Provider tidak ditemukan atau nonaktif.'], 422);
            }
        }

        AiUsageMode::check($provider);
        if ($provider && ! $provider->isDemo()) {
            $instruction = match ($action) {
                'continue' => 'Lanjutkan naskah.',
                'elaborate' => 'Kembangkan uraian.',
                'rewrite' => 'Parafrase teks.',
                'grammar' => 'Koreksi ejaan dan tata bahasa Indonesia. Kembalikan teks hasil koreksi saja.',
                'summarize' => 'Ringkas isi teks.',
                'brainstorm' => 'Usulkan ide penelitian.',
                'chat' => 'Jawab pertanyaan pengguna.',
            };
            $frontier = in_array($action, ['continue', 'elaborate', 'brainstorm'], true);
            $model = $frontier ? $provider->active_frontier_model : $provider->active_worker_model;
            AiUsageMode::check($provider, $model);
            $system = $frontier ? $provider->active_frontier_system_prompt : $provider->active_worker_system_prompt;
            if (in_array($action, ['rewrite', 'grammar'], true)) {
                $instruction .= ' Kembalikan hanya teks revisi. Pertahankan semua token [[SP1]], [[SP2]] dan seterusnya tepat satu kali dan berurutan. Jangan ubah angka, satuan, kutipan langsung, istilah teknis atau tingkat kepastian.';
            }
            $input = "{$instruction} Gaya bahasa {$style}. Utamakan seleksi bila ada.\nInstruksi: {$prompt}\nSeleksi: {$selection}\nKonteks naskah: {$context}";
            $reply = $this->aiStudioService->chat($provider, (string) $model, [['role' => 'user', 'content' => $input]], $system);
            if (! $reply['success']) {
                return response()->json($reply, 502);
            }
            $result = [
                'action' => $action,
                'title' => 'Hasil AI',
                'options' => [$reply['content']],
                'model_used' => $reply['model'],
                'explanation' => 'Model '.$reply['model'],
            ];
        } else {
            $result = $this->aiService->process($action, $selection, $context, $prompt, $style, $provider);
            $result['demo'] = true;
            $result['explanation'] = 'Mode demo. Saran simulasi tanpa panggilan model.';
        }

        return response()->json(array_merge([
            'success' => true,
            'provider' => $provider?->name,
            'provider_uuid' => $provider?->uuid,
        ], $result));
    }

    /**
     * Get active AI providers for Xishie Studio AI selector.
     */
    public function getAiProviders(): JsonResponse
    {
        $this->aiStudioService->ensureDefaultProvidersExist();
        $providers = AiProvider::active()->latest()->get()
            ->filter(fn (AiProvider $provider) => AiUsageMode::accepts($provider))
            ->values();

        $providers = $providers->map(function (AiProvider $provider) {
            return [
                'uuid' => $provider->uuid,
                'name' => $provider->name,
                'provider' => $provider->provider,
                'provider_label' => $provider->provider_label,
                'badge_color' => $provider->badge_color,
                'models' => $provider->models ?? [],
                'default_model' => $provider->default_model,
            ];
        });

        return response()->json([
            'success' => true,
            'providers' => $providers,
        ]);
    }

    /**
     * Get list of research documents stored in the program.
     */
    public function getProgramDocuments(Request $request): JsonResponse
    {
        $query = Document::query();

        if ($request->filled('q')) {
            $searchTerm = trim($request->input('q'));
            $words = preg_split('/\s+/', $searchTerm, -1, PREG_SPLIT_NO_EMPTY);
            $query->where(function ($sub) use ($words) {
                foreach ($words as $word) {
                    $sub->where('title', 'like', "%{$word}%");
                }
            });
        }

        $documents = $query->latest('updated_at')
            ->select(['id', 'uuid', 'title', 'restricted_mode', 'created_at', 'updated_at'])
            ->get();

        return response()->json([
            'success' => true,
            'count' => $documents->count(),
            'documents' => $documents,
        ]);
    }

    /**
     * Search academic and web sources for citations and bibliography.
     */
    public function searchSources(Request $request): JsonResponse
    {
        $request->validate([
            'query' => ['required', 'string', 'min:1', 'max:255'],
            'type' => ['nullable', 'string', 'in:all,journal,book,conference,website,thesis,report'],
        ]);

        $query = $request->input('query');
        $type = $request->input('type');

        $results = $this->citationService->searchSources($query, $type);

        return response()->json([
            'success' => true,
            'query' => $query,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Format a complete bibliography HTML block.
     */
    public function formatBibliography(Request $request): JsonResponse
    {
        $request->validate([
            'sources' => ['required', 'array'],
            'sources.*.title' => ['required', 'string'],
            'style' => ['nullable', 'string', 'in:apa,ieee,harvard,mla,chicago,vancouver'],
            'heading' => ['nullable', 'string', 'max:100'],
        ]);

        $sources = $request->input('sources');
        $style = $request->input('style', 'apa');
        $heading = $request->input('heading', 'DAFTAR PUSTAKA');

        $html = $this->citationService->generateBibliographyHtml($sources, $style, $heading);

        return response()->json([
            'success' => true,
            'style' => $style,
            'heading' => $heading,
            'html' => $html,
        ]);
    }

    /**
     * Generate Microsoft Word-style Table of Contents (Daftar Isi) block.
     */
    public function generateToc(Request $request): JsonResponse
    {
        $request->validate([
            'headings' => ['nullable', 'array'],
            'content_html' => ['nullable', 'string'],
            'html' => ['nullable', 'string'],
            'heading' => ['nullable', 'string', 'max:100'],
            'style' => ['nullable', 'string', 'in:template,classic,modern,formal,simple'],
            'leader' => ['nullable', 'string', 'in:dots,dashes,line,none'],
            'levels' => ['nullable', 'integer', 'min:1', 'max:5'],
            'showPageNumbers' => ['nullable', 'boolean'],
            'rightAlignPageNumbers' => ['nullable', 'boolean'],
            'templateType' => ['nullable', 'string', 'in:auto1,auto2,manual,custom'],
        ]);

        $headings = $request->input('headings');
        $contentHtml = $request->input('content_html') ?? $request->input('html') ?? '';
        $maxLevels = (int) $request->input('levels', 3);

        if (empty($headings) && ! empty($contentHtml)) {
            $headings = $this->tocService->extractHeadingsFromHtml($contentHtml, $maxLevels);
        }

        $headings = $headings ?: [];
        $options = [
            'heading' => $request->input('heading', 'DAFTAR ISI'),
            'style' => $request->input('style', 'template'),
            'leader' => $request->input('leader', 'dots'),
            'levels' => $maxLevels,
            'showPageNumbers' => $request->boolean('showPageNumbers', true),
            'rightAlignPageNumbers' => $request->boolean('rightAlignPageNumbers', true),
            'templateType' => $request->input('templateType', 'auto2'),
        ];

        $html = $this->tocService->generateTocHtml($headings, $options);

        return response()->json([
            'success' => true,
            'count' => count($headings),
            'headings' => $headings,
            'options' => $options,
            'html' => $html,
        ]);
    }

    /**
     * Update an existing Table of Contents block (page numbers only or entire table).
     */
    public function updateToc(Request $request): JsonResponse
    {
        $request->validate([
            'existing_toc_html' => ['required', 'string'],
            'headings' => ['nullable', 'array'],
            'content_html' => ['nullable', 'string'],
            'update_type' => ['required', 'string', 'in:page_numbers,entire'],
            'options' => ['nullable', 'array'],
        ]);

        $existingHtml = $request->input('existing_toc_html');
        $updateType = $request->input('update_type');
        $headings = $request->input('headings');
        $contentHtml = $request->input('content_html', '');
        $options = $request->input('options', []);

        $maxLevels = (int) ($options['levels'] ?? 3);

        if (empty($headings) && ! empty($contentHtml)) {
            $headings = $this->tocService->extractHeadingsFromHtml($contentHtml, $maxLevels);
        }

        $headings = $headings ?: [];

        $html = $this->tocService->updateTocHtml($existingHtml, $headings, $updateType, $options);

        return response()->json([
            'success' => true,
            'update_type' => $updateType,
            'count' => count($headings),
            'html' => $html,
        ]);
    }

    /**
     * Parse HTML into canonical Document model v1.
     */
    public function parseModel(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $model = $this->documentModelService->htmlToModel(
            $request->input('html'),
            $request->input('title', 'Dokumen')
        );

        return response()->json([
            'success' => true,
            'schemaVersion' => DocumentModelService::SCHEMA_VERSION,
            'model' => $model,
        ]);
    }

    /**
     * Render canonical Document model v1 into sanitized HTML.
     */
    public function renderModel(Request $request): JsonResponse
    {
        $request->validate([
            'model' => ['required', 'array'],
        ]);

        $model = $request->input('model');
        $validation = $this->documentModelService->validateModel($model);

        if (! $validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Model dokumen tidak valid.',
                'errors' => $validation['errors'],
            ], 422);
        }

        $html = $this->documentModelService->modelToHtml($model);

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Migrate legacy HTML drafts into canonical model with validation & rollback snapshot.
     */
    public function migrateModel(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->documentModelService->migrateLegacyHtml(
            $request->input('html'),
            $request->input('title', 'Dokumen Migrasi')
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Validate canonical Document model v1 schema.
     */
    public function validateModelEndpoint(Request $request): JsonResponse
    {
        $request->validate([
            'model' => ['required', 'array'],
        ]);

        $validation = $this->documentModelService->validateModel($request->input('model'));

        return response()->json([
            'success' => $validation['valid'],
            'valid' => $validation['valid'],
            'errors' => $validation['errors'],
        ], $validation['valid'] ? 200 : 422);
    }

    /**
     * Apply transactional operation to canonical document model.
     */
    public function applyTransaction(Request $request): JsonResponse
    {
        $request->validate([
            'model' => ['required', 'array'],
            'operation' => ['required', 'array'],
            'operation.type' => ['required', 'string'],
        ]);

        $updatedModel = $this->documentTransactionService->applyOperation(
            $request->input('model'),
            $request->input('operation')
        );

        return response()->json([
            'success' => true,
            'model' => $updatedModel,
        ]);
    }

    /**
     * Compute the exact inverse of an operation for undo/redo stack.
     */
    public function invertTransaction(Request $request): JsonResponse
    {
        $request->validate([
            'operation' => ['required', 'array'],
            'operation.type' => ['required', 'string'],
        ]);

        $inverse = $this->documentTransactionService->invertOperation($request->input('operation'));

        return response()->json([
            'success' => true,
            'inverse' => $inverse,
        ]);
    }

    /**
     * Safe search and replace preserving XML/HTML structure.
     */
    public function searchReplace(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['required', 'string'],
            'find' => ['required', 'string'],
            'replace' => ['required', 'string'],
            'options' => ['nullable', 'array'],
        ]);

        $result = $this->documentTransactionService->searchAndReplace(
            $request->input('html'),
            $request->input('find'),
            $request->input('replace'),
            $request->input('options', [])
        );

        return response()->json($result);
    }

    /**
     * Audit accessibility rules on document model.
     */
    public function accessibilityAudit(Request $request): JsonResponse
    {
        $request->validate([
            'model' => ['nullable', 'array'],
            'html' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
        ]);

        if ($request->filled('model')) {
            $model = $request->input('model');
        } elseif ($request->filled('html') || $request->filled('content')) {
            $html = $request->input('html') ?? $request->input('content');
            $model = $this->documentModelService->htmlToModel($html);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Parameter model atau html wajib diberikan.',
            ], 422);
        }

        $audit = $this->documentTransactionService->auditAccessibility($model);

        return response()->json(array_merge(['success' => true], $audit));
    }

    /**
     * List all tracked revisions in document HTML.
     */
    public function listRevisions(Request $request): JsonResponse
    {
        $request->validate(['html' => ['required', 'string']]);

        $revisions = $this->documentReviewService->extractRevisions($request->input('html'));

        return response()->json([
            'success' => true,
            'count' => count($revisions),
            'revisions' => $revisions,
        ]);
    }

    /**
     * Accept a single tracked change.
     */
    public function acceptRevision(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['required', 'string'],
            'revision_id' => ['required', 'string'],
        ]);

        $html = $this->documentReviewService->acceptRevision(
            $request->input('html'),
            $request->input('revision_id')
        );

        return response()->json([
            'success' => true,
            'revision_id' => $request->input('revision_id'),
            'html' => $html,
        ]);
    }

    /**
     * Reject a single tracked change.
     */
    public function rejectRevision(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['required', 'string'],
            'revision_id' => ['required', 'string'],
        ]);

        $html = $this->documentReviewService->rejectRevision(
            $request->input('html'),
            $request->input('revision_id')
        );

        return response()->json([
            'success' => true,
            'revision_id' => $request->input('revision_id'),
            'html' => $html,
        ]);
    }

    /**
     * Accept all tracked changes in document HTML.
     */
    public function acceptAllRevisions(Request $request): JsonResponse
    {
        $request->validate(['html' => ['required', 'string']]);

        $html = $this->documentReviewService->acceptAllRevisions($request->input('html'));

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Reject all tracked changes in document HTML.
     */
    public function rejectAllRevisions(Request $request): JsonResponse
    {
        $request->validate(['html' => ['required', 'string']]);

        $html = $this->documentReviewService->rejectAllRevisions($request->input('html'));

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Compare two documents and generate a semantic blackline diff.
     */
    public function compareDocuments(Request $request): JsonResponse
    {
        $request->validate([
            'original_html' => ['required', 'string'],
            'modified_html' => ['required', 'string'],
            'author' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $this->documentReviewService->compareDocuments(
            $request->input('original_html'),
            $request->input('modified_html'),
            $request->input('author', 'Reviewer')
        );

        return response()->json($result);
    }

    /**
     * Extract anchored comments from document HTML.
     */
    public function listComments(Request $request): JsonResponse
    {
        $request->validate(['html' => ['required', 'string']]);

        $comments = $this->documentReviewService->extractComments($request->input('html'));

        return response()->json([
            'success' => true,
            'count' => count($comments),
            'comments' => $comments,
        ]);
    }

    /**
     * Create a new server-persisted document.
     */
    public function createServerDocument(Request $request): JsonResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'editor' => ['sometimes', 'array'],
            'summary' => ['nullable', 'string', 'max:255'],
            'content_html' => ['nullable', 'string'],
        ]);

        $content = $this->documentService->sanitizeHtml($request->input('content_html') ?? '<p>Dokumen baru.</p>');
        $model = $this->documentModelService->htmlToModel($content, $request->input('title'));
        $model['editor'] = $request->input('editor', []);

        $doc = DB::transaction(function () use ($request, $content, $model) {
            $doc = Document::create([
                'title' => $request->input('title'),
                'content_html' => $content,
                'model_json' => $model,
                'current_version' => 1,
            ]);
            $this->collaborationService->createVersionSnapshot($doc, 'System', $request->input('summary') ?? 'Inisialisasi dokumen baru');

            return $doc;
        });

        return response()->json([
            'success' => true,
            'document' => $doc->load('versions'),
        ], 201);
    }

    /**
     * Get server document by UUID.
     */
    public function getServerDocument(string $uuid): JsonResponse
    {
        $doc = Document::where('uuid', $uuid)->with('versions')->firstOrFail();

        return response()->json([
            'success' => true,
            'document' => $doc,
        ]);
    }

    /**
     * List all version snapshots for a document.
     */
    public function listVersions(string $uuid): JsonResponse
    {
        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $versions = $doc->versions()->orderByDesc('version_number')->get();

        return response()->json([
            'success' => true,
            'count' => $versions->count(),
            'versions' => $versions,
        ]);
    }

    /**
     * Create a manual version snapshot.
     */
    public function createVersion(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'author' => ['nullable', 'string', 'max:100'],
            'editor' => ['sometimes', 'array'],
            'summary' => ['nullable', 'string', 'max:255'],
            'content_html' => ['nullable', 'string'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'expected_version' => ['nullable', 'integer', 'min:0'],
        ]);

        $version = DB::transaction(function () use ($request, $uuid) {
            $doc = Document::where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            if ($request->filled('expected_version') && $doc->current_version !== $request->integer('expected_version')) {
                abort(409, 'Versi server sudah berubah. Periksa riwayat sebelum menyimpan kembali.');
            }
            if ($request->has('title') || $request->filled('content_html')) {
                $title = $request->input('title', $doc->title);
                $content = $this->documentService->sanitizeHtml($request->input('content_html') ?? $doc->content_html ?? '');
                $doc->update([
                    'title' => $title,
                    'content_html' => $content,
                    'model_json' => array_merge($this->documentModelService->htmlToModel($content, $title), [
                        'editor' => $request->input('editor', $doc->model_json['editor'] ?? []),
                    ]),
                ]);
            }

            return $this->collaborationService->createVersionSnapshot(
                $doc,
                $request->input('author') ?? 'User',
                $request->input('summary')
            );
        });

        return response()->json([
            'success' => true,
            'version' => $version,
        ], 201);
    }

    /**
     * Restore document to an older version.
     */
    public function restoreVersion(Request $request, string $uuid, int $versionNumber): JsonResponse
    {
        $request->validate([
            'author' => ['nullable', 'string', 'max:100'],
        ]);

        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $restored = $this->collaborationService->restoreVersion(
            $doc,
            $versionNumber,
            $request->input('author', 'User')
        );

        return response()->json([
            'success' => true,
            'restored_version' => $restored,
            'document' => $doc->fresh(),
        ]);
    }

    /**
     * Submit collaborative operational transaction to document.
     */
    public function applyCollaborativeOperation(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'operation' => ['required', 'array'],
            'operation.type' => ['required', 'string'],
            'actor' => ['nullable', 'string', 'max:100'],
            'user_email' => ['nullable', 'string', 'email'],
        ]);

        $doc = Document::where('uuid', $uuid)->firstOrFail();

        if ($request->filled('user_email')) {
            $userEmail = $request->input('user_email');
            if ($userEmail !== $doc->owner_email && ! $this->collaborationService->checkPermission($doc, $userEmail, 'editor')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengedit dokumen ini.',
                ], 403);
            }
        }

        $result = $this->collaborationService->applyServerOperation(
            $doc,
            $request->input('operation'),
            $request->input('actor', 'User')
        );

        return response()->json($result);
    }

    /**
     * Send heartbeat and receive active presence.
     */
    public function heartbeatPresence(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'user_id' => ['required', 'string'],
            'user_name' => ['required', 'string'],
            'cursor' => ['nullable', 'array'],
        ]);

        $active = $this->collaborationService->heartbeatPresence(
            $uuid,
            $request->input('user_id'),
            $request->input('user_name'),
            $request->input('cursor', [])
        );

        return response()->json([
            'success' => true,
            'active_users' => $active,
        ]);
    }

    /**
     * Get active presence list.
     */
    public function getPresence(string $uuid): JsonResponse
    {
        $active = $this->collaborationService->getActivePresence($uuid);

        return response()->json([
            'success' => true,
            'active_users' => $active,
        ]);
    }

    /**
     * Get audit log events for document.
     */
    public function getAuditEvents(string $uuid): JsonResponse
    {
        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $events = $doc->auditEvents()->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'count' => $events->count(),
            'events' => $events,
        ]);
    }

    /**
     * Check proofing, PUEBI, and readability.
     */
    public function checkProofing(Request $request): JsonResponse
    {
        $request->validate(['html' => ['required', 'string']]);

        $result = $this->proofingService->checkProofing($request->input('html'));

        return response()->json($result);
    }

    /**
     * Generate text-to-speech segments for Read Aloud.
     */
    public function speechSegments(Request $request): JsonResponse
    {
        $request->validate([
            'html' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
        ]);

        $html = $request->input('html') ?? $request->input('content') ?? '';
        if ($html === '') {
            return response()->json(['success' => false, 'message' => 'Konten naskah wajib diberikan.'], 422);
        }

        $result = $this->proofingService->segmentForSpeech($html);

        return response()->json($result);
    }

    /**
     * Preview single mail merge result.
     */
    public function previewMailMerge(Request $request): JsonResponse
    {
        $request->validate([
            'template' => ['nullable', 'string'],
            'template_html' => ['nullable', 'string'],
            'record' => ['nullable', 'array'],
            'csv' => ['nullable', 'string'],
            'record_index' => ['nullable', 'integer'],
        ]);

        $template = $request->input('template') ?? $request->input('template_html') ?? '';
        $record = $request->input('record');
        $recordIndex = (int) $request->input('record_index', 0);
        $totalRecords = 1;

        if (empty($record) && $request->filled('csv')) {
            $records = $this->mailMergeService->parseCsv($request->input('csv'));
            $totalRecords = count($records);
            $record = $records[$recordIndex] ?? [];
        }

        if (empty($template) || empty($record)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter template dan data record/csv wajib diberikan.',
            ], 422);
        }

        $merged = $this->mailMergeService->mergeSingle($template, $record);

        return response()->json([
            'success' => true,
            'status' => 'success',
            'merged' => $merged,
            'merged_html' => $merged,
            'record_index' => $recordIndex,
            'total_records' => $totalRecords,
        ]);
    }

    /**
     * Perform batch mail merge from template and records or CSV.
     */
    public function batchMailMerge(Request $request): JsonResponse
    {
        $request->validate([
            'template' => ['nullable', 'string'],
            'template_html' => ['nullable', 'string'],
            'records' => ['nullable', 'array'],
            'csv' => ['nullable', 'string'],
            'max_batch' => ['nullable', 'integer', 'max:1000'],
        ]);

        $template = $request->input('template') ?? $request->input('template_html') ?? '';
        $records = $request->input('records');

        if (empty($records) && $request->filled('csv')) {
            $records = $this->mailMergeService->parseCsv($request->input('csv'));
        }

        if (empty($template) || empty($records)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data penerima yang ditemukan.',
            ], 422);
        }

        $maxBatch = (int) $request->input('max_batch', 500);
        $result = $this->mailMergeService->mergeBatch($template, $records, $maxBatch);
        $documents = array_column($result['results'], 'content');

        return response()->json(array_merge([
            'status' => 'success',
            'documents' => $documents,
        ], $result));
    }

    /**
     * Get mail merge layout presets.
     */
    public function getMailMergePresets(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'presets' => $this->mailMergeService->getMergePresets(),
        ]);
    }

    /**
     * Set password protection and editing restriction on document.
     */
    public function setProtection(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'mode' => ['required', 'string', 'in:none,read_only,comments_only'],
            'password' => ['nullable', 'string', 'min:4'],
        ]);

        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $this->protectionService->setProtection(
            $doc,
            $request->input('mode'),
            $request->input('password')
        );

        return response()->json([
            'success' => true,
            'status' => 'success',
            'restricted_mode' => $doc->restricted_mode,
            'is_protected' => ! empty($doc->password_hash),
        ]);
    }

    /**
     * Verify document password.
     */
    public function verifyProtection(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $valid = $this->protectionService->verifyPassword($doc, $request->input('password'));

        return response()->json([
            'success' => $valid,
            'valid' => $valid,
            'verified' => $valid,
        ], $valid ? 200 : 403);
    }
}
