<?php

namespace App\Support\Pdf;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GotenbergClient
{
    public function renderHtml(string $html): string
    {
        $url = rtrim((string) config('services.gotenberg.url'), '/');

        $response = Http::timeout(30)
            ->attach('files', $html, 'index.html')
            ->post("{$url}/forms/chromium/convert/html");

        if (! $response->successful()) {
            throw new RuntimeException('PDF-Rendering fehlgeschlagen: HTTP '.$response->status());
        }

        $contentType = (string) $response->header('Content-Type');

        if (! str_starts_with($contentType, 'application/pdf')) {
            throw new RuntimeException('PDF-Rendering fehlgeschlagen: Antwort ist kein PDF.');
        }

        $body = $response->body();

        if ($body === '') {
            throw new RuntimeException('PDF-Rendering fehlgeschlagen: leere Antwort.');
        }

        return $body;
    }
}
