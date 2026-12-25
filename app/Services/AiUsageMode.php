<?php

namespace App\Services;

use App\Models\AiProvider;

final class AiUsageMode
{
    public const LABELS = ['provider' => 'Penyedia pilihan', 'local' => 'Privat · Ollama lokal', 'off' => 'Tanpa AI'];

    public static function current(): string
    {
        return request()->cookie('ai_usage') ?? 'provider';
    }

    public static function localUrl(?string $url): ?string
    {
        if (! preg_match('~\A(https?)://(localhost|127\.0\.0\.1|\[::1\])(?::([0-9]{1,5}))?/?\z~i', trim((string) $url), $parts)) {
            return null;
        }

        $host = strtolower($parts[2]) === 'localhost' ? '127.0.0.1' : $parts[2];

        return strtolower($parts[1]).'://'.$host.(isset($parts[3]) ? ':'.$parts[3] : '');
    }

    public static function allows(string $driver, ?string $url): bool
    {
        return match (self::current()) {
            'provider' => true,
            'local' => $driver === 'ollama' && self::localUrl($url) !== null,
            default => false,
        };
    }

    public static function accepts(AiProvider $provider): bool
    {
        return self::allows($provider->provider, $provider->base_url)
            && (self::current() !== 'local' || ! $provider->isDemo());
    }

    public static function check(?AiProvider $provider, ?string $model = null): void
    {
        if (self::current() === 'provider') {
            return;
        }
        abort_if(self::current() === 'off', 403, 'AI dinonaktifkan. Ubah mode di AI Studio untuk melanjutkan.');
        abort_unless($provider && self::accepts($provider), 403, 'Mode privat hanya mengizinkan Ollama di komputer server.');
        abort_if(preg_match('/(?:^|[-:])cloud(?:$|[-:])/i', (string) $model), 403, 'Pilih model Ollama yang terpasang secara lokal.');
    }
}
