<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

class CitationSourceReader
{
    private const MAX_BYTES = 20 * 1024 * 1024;

    public function read(string $url): array
    {
        try {
            $uri = new Uri($url);
            for ($hop = 0; $hop <= 5; $hop++) {
                [$content, $redirect] = $this->download($uri);
                if ($redirect !== '') {
                    $uri = UriResolver::resolve($uri, new Uri($redirect));
                    continue;
                }
                if (str_starts_with($content, '%PDF-')) {
                    return ['pdf' => $content, 'url' => (string) $uri];
                }

                return ['passages' => $this->paragraphs($content), 'url' => (string) $uri];
            }
        } catch (InvalidArgumentException) {
            abort(422, 'URL sumber tidak valid.');
        }

        abort(422, 'Terlalu banyak pengalihan. Gunakan tautan langsung ke artikel atau PDF.');
    }

    private function download(Uri $uri): array
    {
        $host = $uri->getHost();
        $scheme = $uri->getScheme();
        if (! in_array($scheme, ['http', 'https'], true) || $uri->getUserInfo() !== '' || $uri->getPort() !== null
            || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.[a-z]{2,}$/i', $host)) {
            abort(422, 'Gunakan URL artikel publik atau pilih PDF di perangkat.');
        }

        // Resolve and pin every hop separately so redirects cannot reach private services.
        $ip = gethostbyname($host);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
            abort(422, 'Alamat sumber tidak dapat dijangkau. Pilih PDF di perangkat.');
        }
        $port = $scheme === 'https' ? 443 : 80;
        $body = '';
        $curl = curl_init((string) $uri);
        curl_setopt_array($curl, [
            CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"],
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'SahabatPenelitian/1.0 (citation reader)',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    return 0;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);
        $success = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($success && $status >= 300 && $status < 400) {
            $redirect = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
            if ($redirect) {
                return ['', $redirect];
            }
        }
        if (! $success || $status !== 200 || $body === '') {
            abort(422, 'Artikel tidak dapat dibaca. Gunakan tautan teks lengkap atau PDF maksimal 20 MB.');
        }

        return [$body, ''];
    }

    public function paragraphs(string $html): array
    {
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        foreach ($xpath->query('//script|//style|//nav|//footer|//aside|//form|//noscript|//*[@hidden]') as $node) {
            $node->parentNode?->removeChild($node);
        }
        $root = $xpath->query('//article[.//p]')->item(0) ?? $xpath->query('//main')->item(0) ?? $doc;
        $section = '';
        $passages = [];
        foreach ($xpath->query('.//h1|.//h2|.//h3|.//h4|.//p|.//figcaption|.//tr', $root) as $node) {
            $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
            if (str_starts_with($node->nodeName, 'h')) {
                $section = mb_substr($text, 0, 160);
            } elseif ($text !== '') {
                $passages[] = ['text' => $text, 'section' => $section, 'paragraph' => count($passages) + 1];
            }
        }
        if (! $passages) {
            abort(422, 'Teks artikel tidak tersedia. Pilih PDF yang memuat teks.');
        }

        return $passages;
    }
}
