<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CitationPdfController extends Controller
{
    private const MAX_BYTES = 20 * 1024 * 1024;

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->header('Content-Type') === 'application/pdf', 415, 'Pilih berkas PDF.');
        abort_if((int) $request->header('Content-Length') > self::MAX_BYTES, 413, 'Ukuran PDF maksimal 20 MB.');

        // Read the raw PUT body so PHP's multipart upload limit does not truncate papers.
        $bytes = stream_get_contents($request->getContent(true), self::MAX_BYTES + 1);
        abort_if(strlen($bytes) > self::MAX_BYTES, 413, 'Ukuran PDF maksimal 20 MB.');
        abort_unless(str_starts_with($bytes, '%PDF-') && str_contains(substr($bytes, -4096), '%%EOF'),
            422, 'Berkas PDF tidak lengkap atau rusak.');

        // Reusing a paper in this session should not store one copy per citation.
        $key = 'citation_files.'.hash('sha256', $bytes);
        $existing = $request->session()->get($key);
        if ($existing && Storage::disk('local')->exists("citation-pdfs/{$existing}.pdf")) {
            return response()->json(['id' => 'server-'.$existing]);
        }

        $id = (string) Str::uuid();
        $saved = Storage::disk('local')->put("citation-pdfs/{$id}.pdf", $bytes, 'private');
        abort_unless($saved, 503, 'PDF gagal disimpan di server.');

        // The uploading session can read a new attachment before the next autosave.
        $request->session()->put($key, $id);
        $request->session()->put("citation_pdfs.{$id}", true);

        return response()->json(['id' => 'server-'.$id], 201);
    }

    public function show(Request $request, string $id): StreamedResponse
    {
        if (! $request->session()->has("citation_pdfs.{$id}")) {
            $uuid = $request->query('doc');
            abort_unless(is_string($uuid) && Str::isUuid($uuid), 404);
            $document = Document::where('uuid', $uuid)->firstOrFail(['content_html', 'owner_id']);
            abort_if($document->owner_id && $document->owner_id !== $request->user()?->id, 403);
            abort_unless(str_contains((string) $document->content_html, 'data-pdf-id="server-'.$id.'"'), 404);
        }

        $path = "citation-pdfs/{$id}.pdf";
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, 'sumber.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
