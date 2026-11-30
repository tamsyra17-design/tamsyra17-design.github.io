<?php

namespace App\Services\Pos;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * HTTP client for the POS shop API (`/api/shop/*`), authenticated with the
 * shared key in the X-Shop-Key header.
 */
class PosClient
{
    public static function configured(): bool
    {
        return filled(config('services.pos.url')) && filled(config('services.pos.key'));
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws RequestException
     */
    public function items(): array
    {
        return $this->request()->get('api/shop/items')->throw()->json('data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function createOrder(array $payload): array
    {
        return $this->request()->post('api/shop/orders', $payload)->throw()->json('data', []);
    }

    /**
     * Image bytes from a POS item photo URL (only on the POS host), or null.
     *
     * The POS writes its public https:// address into photo links, but this
     * server reaches the POS directly (POS_URL / POS_RESOLVE), where the
     * public certificate is not served. So the photo is fetched with POS_URL's
     * scheme. A photo that cannot be fetched is skipped: it must never stop
     * the stock and price sync.
     */
    public function download(string $url): ?string
    {
        $base = (string) config('services.pos.url');

        if (parse_url($url, PHP_URL_HOST) !== parse_url($base, PHP_URL_HOST)) {
            return null;
        }

        $scheme = parse_url($base, PHP_URL_SCHEME);
        if (is_string($scheme) && $scheme !== '') {
            $url = preg_replace('#^https?://#i', $scheme.'://', $url) ?? $url;
        }

        try {
            $response = Http::timeout(15)->withOptions($this->resolveOptions($url))->get($url);
        } catch (Throwable $e) {
            Log::warning('POS photo download failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }

        return $response->successful() ? $response->body() : null;
    }

    private function request(): PendingRequest
    {
        if (! self::configured()) {
            throw new RuntimeException('The POS link is not configured (POS_URL / POS_API_KEY).');
        }

        $base = rtrim((string) config('services.pos.url'), '/').'/';

        return Http::baseUrl($base)
            ->withHeaders(['X-Shop-Key' => (string) config('services.pos.key')])
            ->withOptions($this->resolveOptions($base))
            ->acceptJson()
            ->timeout(15)
            ->connectTimeout(5);
    }

    /**
     * Pin the POS host to POS_RESOLVE (the Host header and URL stay the same).
     *
     * @return array<string, mixed>
     */
    private function resolveOptions(string $url): array
    {
        $ip = (string) config('services.pos.resolve');
        $host = (string) parse_url($url, PHP_URL_HOST);

        if ($ip === '' || $host === '') {
            return [];
        }

        $port = parse_url($url, PHP_URL_PORT) ?: (parse_url($url, PHP_URL_SCHEME) === 'https' ? 443 : 80);

        return ['curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]]];
    }
}
