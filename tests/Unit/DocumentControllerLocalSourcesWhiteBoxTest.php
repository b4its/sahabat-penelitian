<?php

use App\Http\Controllers\DocumentController;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);

test('white-box: getProgramDocuments returns all manuscripts with success count and documents array', function () {
    $controller = app(DocumentController::class);

    $prefix = 'WBProgDoc_'.uniqid();
    $doc1 = Document::create([
        'uuid' => (string) Str::uuid(),
        'title' => "{$prefix} Riset Algoritma Genetika",
        'content_html' => '<p>Konten GA</p>',
    ]);
    $doc2 = Document::create([
        'uuid' => (string) Str::uuid(),
        'title' => "{$prefix} Riset Logika Fuzzy",
        'content_html' => '<p>Konten Fuzzy</p>',
    ]);

    $request = Request::create('/api/documents/program-documents', 'GET', [
        'q' => $prefix,
    ]);

    $response = $controller->getProgramDocuments($request);

    expect($response)->toBeInstanceOf(JsonResponse::class);
    $data = $response->getData(true);
    expect($data['success'])->toBeTrue()
        ->and($data['count'])->toBe(2)
        ->and(array_column($data['documents'], 'uuid'))->toContain($doc1->uuid, $doc2->uuid);
});

test('white-box: getProgramDocuments filters manuscripts by keyword', function () {
    $controller = app(DocumentController::class);

    $prefix = 'WBFilter_'.uniqid();
    $docTarget = Document::create([
        'uuid' => (string) Str::uuid(),
        'title' => "{$prefix} Rekayasa Perangkat Lunak Terdistribusi",
        'content_html' => '<p>Konten RPL</p>',
    ]);
    Document::create([
        'uuid' => (string) Str::uuid(),
        'title' => "{$prefix} Sistem Basis Data Relasional",
        'content_html' => '<p>Konten DB</p>',
    ]);

    $request = Request::create('/api/documents/program-documents', 'GET', [
        'q' => "{$prefix} Rekayasa",
    ]);

    $response = $controller->getProgramDocuments($request);
    $data = $response->getData(true);

    expect($data['success'])->toBeTrue()
        ->and($data['count'])->toBe(1)
        ->and($data['documents'][0]['uuid'])->toBe($docTarget->uuid)
        ->and($data['documents'][0]['title'])->toBe($docTarget->title);
});

test('white-box: getServerDocument returns target manuscript content and version relations', function () {
    $controller = app(DocumentController::class);

    $uuid = (string) Str::uuid();
    $title = 'Naskah Server WB '.uniqid();
    $content = '<p>Konten naskah server untuk pengujian white-box.</p>';

    $doc = Document::create([
        'uuid' => $uuid,
        'title' => $title,
        'content_html' => $content,
        'current_version' => 1,
    ]);

    $response = $controller->getServerDocument($uuid);

    expect($response)->toBeInstanceOf(JsonResponse::class);
    $data = $response->getData(true);
    expect($data['success'])->toBeTrue()
        ->and($data['document']['uuid'])->toBe($uuid)
        ->and($data['document']['title'])->toBe($title)
        ->and($data['document']['content_html'])->toBe($content);
});

test('white-box: editor index loads programDocuments collection into view data', function () {
    $controller = app(DocumentController::class);

    $uuid = (string) Str::uuid();
    $title = 'Naskah Koleksi View '.uniqid();
    Document::create([
        'uuid' => $uuid,
        'title' => $title,
        'content_html' => '<p>Konten</p>',
    ]);

    $request = Request::create('/editor', 'GET');
    $view = $controller->index($request);

    $viewData = $view->getData();
    expect($viewData)->toHaveKey('programDocuments')
        ->and($viewData['programDocuments'])->toBeInstanceOf(Collection::class)
        ->and($viewData['programDocuments']->pluck('uuid'))->toContain($uuid);
});
