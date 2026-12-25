<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentModelService;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __construct(
        protected ?DocumentService $documentService = null,
        protected ?DocumentModelService $documentModelService = null,
    ) {
        $this->documentService = $documentService ?? app(DocumentService::class);
        $this->documentModelService = $documentModelService ?? app(DocumentModelService::class);
    }

    /**
     * Display the main Panel Dashboard view with research metrics and recent activity.
     */
    public function dashboard(): View
    {

        $totalDocuments = Document::count();
        $totalVersions = DocumentVersion::count();
        $protectedDocuments = Document::where('restricted_mode', '!=', 'none')
            ->orWhereNotNull('password_hash')
            ->count();

        $recentDocuments = Document::latest('updated_at')->latest('id')->paginate(5, ['*'], 'recent_page')->withQueryString();
        $latestDocument = $recentDocuments->onFirstPage()
            ? $recentDocuments->first()
            : Document::latest('updated_at')->latest('id')->first();
        $sources = collect(data_get($latestDocument?->model_json, 'editor.sources', []))
            ->pluck('title')->filter(fn ($title) => is_string($title) && trim($title) !== '')
            ->reverse()->take(4);

        $resume = null;
        if ($latestDocument && $latestDocument->restricted_mode === 'none' && empty($latestDocument->password_hash)) {
            $html = $latestDocument->content_html ?? '';
            $point = data_get($latestDocument->model_json, 'editor.resume');
            $lines = preg_split('/\R+/u', trim($this->documentService->convertToPlainText($html)));
            $resume = [
                'words' => is_int($point['words'] ?? null) ? $point['words'] : $this->documentService->calculateStats($html)['word_count'],
                'chapters' => preg_match_all('/<h[1-3]\b[^>]*>\s*(?:<[^>]+>\s*)*bab\s+(?:[ivxlcdm]+|\d+)\b/iu', $html),
                'line' => Str::limit(is_string($point['line'] ?? null) && filled($point['line']) ? $point['line'] : (string) end($lines), 180),
            ];
        }

        $recentAudits = AuditEvent::with('document:id,title')
            ->whereIn('event_type', [
                'version_created', 'version_restored', 'document_imported',
                'document_created', 'document_cloned', 'document_deleted',
            ])->latest()->latest('id')->take(5)->get();

        return view('panel.dashboard', [
            'totalDocuments' => $totalDocuments,
            'totalVersions' => $totalVersions,
            'protectedDocuments' => $protectedDocuments,
            'recentDocuments' => $recentDocuments,
            'recentAudits' => $recentAudits,
            'latestDocument' => $latestDocument,
            'sources' => $sources,
            'resume' => $resume,
        ]);
    }

    /**
     * Display the Document Management view with search and filter capabilities.
     */
    public function documents(Request $request): View
    {

        $query = Document::query();

        if ($request->filled('q')) {
            $searchTerm = trim($request->input('q'));
            $query->where('title', 'like', "%{$searchTerm}%");
        }
        $totalCount = (clone $query)->count();

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'protected') {
                $query->where(function ($q) {
                    $q->where('restricted_mode', '!=', 'none')->orWhereNotNull('password_hash');
                });
            } elseif ($status === 'open') {
                $query->where('restricted_mode', 'none')->whereNull('password_hash');
            }
        }

        $documents = $query->latest('updated_at')->latest('id')->paginate(5)->withQueryString();

        return view('panel.documents', [
            'documents' => $documents,
            'searchQuery' => $request->input('q', ''),
            'currentFilter' => $request->input('status', 'all'),
            'totalCount' => $totalCount,
        ]);
    }

    /**
     * Create a new research document or import from local computer, and redirect to editor.
     */
    public function storeDocument(Request $request): RedirectResponse|JsonResponse
    {
        $hasFile = $request->hasFile('file');

        $rules = [
            'template' => ['nullable', 'string', 'in:journal,thesis,proposal,blank'],
            'restricted_mode' => ['nullable', 'string', 'in:none,read_only,comments_only'],
        ];

        if ($hasFile) {
            $rules['file'] = ['required', 'file', 'max:20480'];
            $rules['title'] = ['nullable', 'string', 'max:255'];
            $rules['import_title'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['title'] = ['required', 'string', 'max:255'];
        }

        $request->validate($rules);

        $restrictedMode = $request->input('restricted_mode', 'none');
        $template = $request->input('template', 'journal');

        if ($hasFile) {
            $uploadedFile = $request->file('file');
            $originalName = $uploadedFile->getClientOriginalName();
            $parsed = $this->documentService->parseFile($uploadedFile, $originalName);

            $rawTitle = $request->input('title') ?: $request->input('import_title');
            if (empty($rawTitle)) {
                $rawTitle = ! empty($parsed['title']) ? $parsed['title'] : pathinfo($originalName, PATHINFO_FILENAME);
            }
            $title = trim($rawTitle);
            $contentHtml = $parsed['content_html'] ?? '<p>Konten naskah berhasil diimpor.</p>';
            $modelJson = $this->documentModelService->htmlToModel($contentHtml, $title);
            $changeSummary = "Impor naskah dari komputer lokal: {$originalName}";
            $auditDetails = [
                'source' => 'local_import',
                'original_name' => $originalName,
                'format' => $parsed['format'] ?? null,
                'file_size' => $uploadedFile->getSize(),
                'title' => $title,
            ];
            $successMessage = "Naskah \"{$title}\" dari komputer lokal berhasil diimpor ke sistem.";
        } else {
            $title = trim($request->input('title'));
            $contentHtml = match ($template) {
                'thesis' => $this->getThesisTemplate($title),
                'proposal' => $this->getProposalTemplate($title),
                'blank' => '<p><br></p>',
                default => $this->getJournalTemplate($title),
            };
            $modelJson = $this->documentModelService->htmlToModel($contentHtml, $title);
            $changeSummary = 'Inisiasi draf naskah awal via Panel Riset';
            $auditDetails = ['template' => $template, 'title' => $title, 'source' => 'template'];
            $successMessage = "Dokumen {$title} berhasil dibuat.";
        }

        $document = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'restricted_mode' => $restrictedMode,
            'current_version' => 1,
        ]);

        // Create initial snapshot version in system database
        DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'title' => $title,
            'content_html' => $contentHtml,
            'model_json' => $modelJson,
            'author' => 'Dr. Peneliti (Penulis Utama)',
            'change_summary' => $changeSummary,
        ]);

        // Log audit event in system database
        AuditEvent::create([
            'document_id' => $document->id,
            'event_type' => $hasFile ? 'document_imported' : 'document_created',
            'actor' => 'Dr. Peneliti',
            'details' => $auditDetails,
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'document' => $document->load('versions'),
                'redirect_url' => url("/editor?doc={$document->uuid}"),
                'message' => $successMessage,
            ]);
        }

        return redirect("/editor?doc={$document->uuid}")->with('success', $successMessage);
    }

    /**
     * Duplicate an existing document.
     */
    public function cloneDocument(Request $request, string $uuid): RedirectResponse
    {
        $sourceDoc = Document::where('uuid', $uuid)->firstOrFail();

        $cloned = Document::create([
            'uuid' => (string) Str::uuid(),
            'title' => "(Salinan) {$sourceDoc->title}",
            'content_html' => $sourceDoc->content_html,
            'model_json' => $sourceDoc->model_json,
            'restricted_mode' => $sourceDoc->restricted_mode,
            'current_version' => 1,
        ]);

        // Copy version
        DocumentVersion::create([
            'document_id' => $cloned->id,
            'version_number' => 1,
            'title' => $cloned->title,
            'content_html' => $sourceDoc->content_html ?? '<p>Konten salinan dokumen.</p>',
            'author' => 'Sistem Panel',
            'change_summary' => "Duplikasi dari berkas {$sourceDoc->title}",
        ]);

        AuditEvent::create([
            'document_id' => $cloned->id,
            'event_type' => 'document_cloned',
            'actor' => 'Sistem Panel',
            'details' => ['source_uuid' => $sourceDoc->uuid],
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('panel.documents')->with('success', "Naskah {$cloned->title} berhasil diduplikasi.");
    }

    /**
     * Delete a document from the system.
     */
    public function destroyDocument(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $doc = Document::where('uuid', $uuid)->firstOrFail();
        $title = $doc->title;
        $doc->versions()->delete();
        $doc->delete();

        AuditEvent::create([
            'document_id' => null,
            'event_type' => 'document_deleted',
            'actor' => session('panel_user_name', 'Dr. Peneliti'),
            'details' => ['title' => $title, 'single' => true],
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Dokumen {$title} telah berhasil dihapus.",
            ]);
        }

        return redirect()->route('panel.documents')->with('success', "Dokumen {$title} telah berhasil dihapus.");
    }

    /**
     * Get all document UUIDs and titles matching current filter for multiple choice select-all.
     */
    public function allDocumentUuids(Request $request): JsonResponse
    {
        $query = Document::query();

        if ($request->filled('q')) {
            $searchTerm = trim($request->input('q'));
            $query->where('title', 'like', "%{$searchTerm}%");
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'protected') {
                $query->where(function ($q) {
                    $q->where('restricted_mode', '!=', 'none')->orWhereNotNull('password_hash');
                });
            } elseif ($status === 'open') {
                $query->where('restricted_mode', 'none')->whereNull('password_hash');
            }
        }

        $documents = $query->latest()->get(['uuid', 'title']);

        return response()->json([
            'success' => true,
            'total' => $documents->count(),
            'documents' => $documents,
        ]);
    }

    /**
     * Bulk clone multiple selected documents.
     */
    public function bulkCloneDocuments(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'uuids' => ['required_without:select_all_scope', 'array'],
            'uuids.*' => ['string'],
            'select_all_scope' => ['nullable', 'string', 'in:pagination,all_records'],
            'query_q' => ['nullable', 'string'],
            'query_status' => ['nullable', 'string'],
        ]);

        if ($request->input('select_all_scope') === 'all_records') {
            $query = Document::query();
            if ($request->filled('query_q')) {
                $searchTerm = trim($request->input('query_q'));
                $query->where('title', 'like', "%{$searchTerm}%");
            }
            if ($request->filled('query_status')) {
                $status = $request->input('query_status');
                if ($status === 'protected') {
                    $query->where(function ($q) {
                        $q->where('restricted_mode', '!=', 'none')->orWhereNotNull('password_hash');
                    });
                } elseif ($status === 'open') {
                    $query->where('restricted_mode', 'none')->whereNull('password_hash');
                }
            }
            $documents = $query->get();
        } else {
            $uuids = $request->input('uuids', []);
            $documents = Document::whereIn('uuid', $uuids)->get();
        }

        if ($documents->isEmpty()) {
            return back()->with('error', 'Tidak ada naskah valid yang dipilih untuk diduplikasi.');
        }

        $clonedCount = 0;
        foreach ($documents as $sourceDoc) {
            $cloned = Document::create([
                'uuid' => (string) Str::uuid(),
                'title' => "(Salinan) {$sourceDoc->title}",
                'content_html' => $sourceDoc->content_html,
                'model_json' => $sourceDoc->model_json,
                'restricted_mode' => $sourceDoc->restricted_mode,
                'current_version' => 1,
            ]);

            DocumentVersion::create([
                'document_id' => $cloned->id,
                'version_number' => 1,
                'title' => $cloned->title,
                'content_html' => $sourceDoc->content_html ?? '<p>Konten salinan dokumen.</p>',
                'author' => session('panel_user_name', 'Dr. Peneliti'),
                'change_summary' => "Duplikasi massal dari berkas {$sourceDoc->title}",
            ]);

            AuditEvent::create([
                'document_id' => $cloned->id,
                'event_type' => 'document_cloned',
                'actor' => session('panel_user_name', 'Dr. Peneliti'),
                'details' => ['source_uuid' => $sourceDoc->uuid, 'bulk' => true],
                'ip_address' => $request->ip(),
            ]);

            $clonedCount++;
        }

        $msg = "{$clonedCount} naskah penelitian berhasil diduplikasi.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'count' => $clonedCount,
            ]);
        }

        return redirect()->route('panel.documents')->with('success', $msg);
    }

    /**
     * Bulk delete multiple selected documents.
     */
    public function bulkDestroyDocuments(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'uuids' => ['required_without:select_all_scope', 'array'],
            'uuids.*' => ['string'],
            'select_all_scope' => ['nullable', 'string', 'in:pagination,all_records'],
            'query_q' => ['nullable', 'string'],
            'query_status' => ['nullable', 'string'],
        ]);

        if ($request->input('select_all_scope') === 'all_records') {
            $query = Document::query();
            if ($request->filled('query_q')) {
                $searchTerm = trim($request->input('query_q'));
                $query->where('title', 'like', "%{$searchTerm}%");
            }
            if ($request->filled('query_status')) {
                $status = $request->input('query_status');
                if ($status === 'protected') {
                    $query->where(function ($q) {
                        $q->where('restricted_mode', '!=', 'none')->orWhereNotNull('password_hash');
                    });
                } elseif ($status === 'open') {
                    $query->where('restricted_mode', 'none')->whereNull('password_hash');
                }
            }
            $documents = $query->get();
        } else {
            $uuids = $request->input('uuids', []);
            $documents = Document::whereIn('uuid', $uuids)->get();
        }

        if ($documents->isEmpty()) {
            return back()->with('error', 'Tidak ada naskah valid yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        foreach ($documents as $doc) {
            $title = $doc->title;
            $doc->versions()->delete();
            $doc->delete();

            AuditEvent::create([
                'document_id' => null,
                'event_type' => 'document_deleted',
                'actor' => session('panel_user_name', 'Dr. Peneliti'),
                'details' => ['title' => $title, 'bulk' => true],
                'ip_address' => $request->ip(),
            ]);

            $deletedCount++;
        }

        $msg = "{$deletedCount} naskah penelitian berhasil dihapus.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'count' => $deletedCount,
            ]);
        }

        return redirect()->route('panel.documents')->with('success', $msg);
    }

    /**
     * Update researcher profile data stored in session.
     */
    public function updateProfile(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        session([
            'panel_user_name' => trim($validated['name']),
            'panel_user_role' => trim($validated['role'] ?? 'Penulis Utama'),
            'panel_user_email' => trim($validated['email'] ?? 'dr.peneliti@sahabatpenelitian.id'),
            'panel_user_affiliation' => trim($validated['affiliation'] ?? 'Pusat Riset Komputasi & Bahasa'),
        ]);

        AuditEvent::create([
            'document_id' => null,
            'event_type' => 'profile_updated',
            'actor' => session('panel_user_name'),
            'details' => ['role' => session('panel_user_role'), 'email' => session('panel_user_email')],
            'ip_address' => $request->ip(),
        ]);

        $msg = 'Profil peneliti berhasil diperbarui.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'user' => [
                    'name' => session('panel_user_name'),
                    'role' => session('panel_user_role'),
                    'email' => session('panel_user_email'),
                    'affiliation' => session('panel_user_affiliation'),
                ],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Logout from the panel session.
     */
    public function logout(Request $request): RedirectResponse
    {
        AuditEvent::create([
            'document_id' => null,
            'event_type' => 'user_logged_out',
            'actor' => session('panel_user_name', 'Dr. Peneliti'),
            'details' => ['action' => 'logout'],
            'ip_address' => $request->ip(),
        ]);

        $request->session()->forget([
            'panel_user_name',
            'panel_user_role',
            'panel_user_email',
            'panel_user_affiliation',
        ]);

        return redirect('/')->with('success', 'Anda telah berhasil keluar dari Panel Riset.');
    }

    /**
     * Templates for initial documents
     */
    protected function getJournalTemplate(string $title): string
    {
        return $this->outline($title, [
            'Abstrak', '1. Pendahuluan', '2. Metodologi Penelitian', '3. Hasil dan Pembahasan',
            '4. Kesimpulan', 'Daftar Pustaka',
        ]);
    }

    protected function getThesisTemplate(string $title): string
    {
        return $this->outline($title, [
            'BAB I PENDAHULUAN', '1.1 Latar Belakang Masalah', '1.2 Rumusan Masalah',
            '1.3 Tujuan Penelitian', '1.4 Manfaat Penelitian', 'BAB II TINJAUAN PUSTAKA',
            '2.1 Penelitian Terdahulu', '2.2 Landasan Teori', 'BAB III METODE PENELITIAN',
            '3.1 Pengumpulan Data', '3.2 Analisis Data', 'BAB IV HASIL DAN PEMBAHASAN',
            'BAB V PENUTUP', '5.1 Kesimpulan', '5.2 Saran', 'Daftar Pustaka',
        ]);
    }

    protected function getProposalTemplate(string $title): string
    {
        return $this->outline('Proposal Penelitian: '.$title, [
            'Latar Belakang', 'Rumusan Masalah', 'Tujuan Penelitian', 'Tinjauan Pustaka',
            'Metode Penelitian', 'Jadwal dan Anggaran', 'Daftar Pustaka',
        ]);
    }

    private function outline(string $title, array $sections): string
    {
        $html = '<h1>'.e($title).'</h1>';
        foreach ($sections as $section) {
            $tag = preg_match('/^\d+\.\d+/', $section) ? 'h3' : 'h2';
            $html .= "<{$tag}>".e($section)."</{$tag}><p><br></p>";
        }

        return $html;
    }
}
