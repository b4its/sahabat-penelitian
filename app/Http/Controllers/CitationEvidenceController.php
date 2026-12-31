<?php

namespace App\Http\Controllers;

use App\Services\AiUsageMode;

use App\Models\AiProvider;
use App\Services\CitationEvidenceService;
use App\Services\CitationSourceReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CitationEvidenceController extends Controller
{
    public function source(Request $request, CitationSourceReader $reader): Response|JsonResponse
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:4096', 'url:http,https']]);
        abort_if(AiUsageMode::current() === 'local', 403, 'Gunakan PDF lokal untuk memeriksa sumber dalam mode privat.');
        $source = $reader->read($data['url']);
        if (isset($source['pdf'])) {
            return response($source['pdf'], 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="source.pdf"',
                'X-Content-Type-Options' => 'nosniff',
                'X-Source-Url' => $source['url'],
            ]);
        }

        return response()->json($source);
    }

    public function verify(Request $request, CitationEvidenceService $service): JsonResponse
    {
        $data = $request->validate([
            'claim' => ['required', 'string', 'max:3000'],
            'provider_uuid' => ['required', 'uuid'],
            'passages' => ['required', 'array', 'list', 'max:100'],
            'passages.*' => ['required', 'string', 'max:12000'],
        ]);
        abort_if(mb_strlen(implode('', $data['passages'])) > 12000, 422, 'Teks sumber terlalu panjang.');
        $provider = AiProvider::active()->where('uuid', $data['provider_uuid'])->first();
        abort_unless($provider, 422, 'Pilih provider aktif di AI Studio.');

        AiUsageMode::check($provider, $provider->active_frontier_model);

        return response()->json($service->verify($provider, $data['claim'], $data['passages']));
    }
}
