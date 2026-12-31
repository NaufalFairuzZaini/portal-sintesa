<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Alamat layanan Python Telebulk & OCR.
 *
 * Lokal/VPS (bawaan): http://127.0.0.1:8001 dan http://127.0.0.1:8002.
 * Split hosting (InfinityFree + Render): isi TELEBULK_SERVICE_URL dan
 * OCR_SERVICE_URL di .env, mis.
 *   TELEBULK_SERVICE_URL=https://bot-telebulk-sintesa.onrender.com/telebulk
 *   OCR_SERVICE_URL=https://bot-telebulk-sintesa.onrender.com/ocr
 * SERVICE_TOKEN yang sama dipasang di kedua sisi; layanan Python menolak
 * request tanpa header X-Service-Token bila token terisi di sana.
 */
class PythonServices
{
    public static function telebulkBase(): string
    {
        return rtrim((string) config('services.telegram.service_url', 'http://127.0.0.1:8001'), '/');
    }

    public static function ocrBase(): string
    {
        return rtrim((string) config('services.ocr.service_url', 'http://127.0.0.1:8002'), '/');
    }

    public static function telebulkIsExternal(): bool
    {
        return self::isExternal(self::telebulkBase());
    }

    public static function ocrIsExternal(): bool
    {
        return self::isExternal(self::ocrBase());
    }

    public static function isExternal(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return !in_array($host, ['127.0.0.1', 'localhost', '::1', ''], true);
    }

    /**
     * HTTP client siap pakai dengan token bersama.
     * Timeout bawaan longgar untuk cold start Render gratis (~1 menit).
     */
    public static function http(int $timeout = 90): PendingRequest
    {
        $request = Http::timeout($timeout)
            ->connectTimeout(min(15, $timeout))
            ->acceptJson();

        $token = (string) config('services.telegram.service_token', '');
        if ($token !== '') {
            $request = $request->withHeaders(['X-Service-Token' => $token]);
        }

        return $request;
    }
}
