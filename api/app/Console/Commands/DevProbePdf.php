<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DevProbePdf extends Command
{
    protected $signature = 'dev:probe-pdf';

    protected $description = 'Verify Gotenberg PDF rendering works in dev';

    public function handle(): int
    {
        $url = rtrim((string) config('services.gotenberg.url'), '/');

        $response = Http::timeout(30)
            ->attach('files', '<html><body><h1>WerkstattOS Dev Probe</h1></body></html>', 'index.html')
            ->post("{$url}/forms/chromium/convert/html");

        if (! $response->successful()) {
            $this->error('Gotenberg probe failed: '.$response->status());

            return self::FAILURE;
        }

        $contentType = (string) $response->header('Content-Type');

        if (! str_starts_with($contentType, 'application/pdf')) {
            $this->error('Gotenberg probe failed: response is not PDF');

            return self::FAILURE;
        }

        if (strlen($response->body()) < 100) {
            $this->error('Gotenberg probe failed: PDF too small');

            return self::FAILURE;
        }

        $this->info('Gotenberg probe OK ('.strlen($response->body()).' bytes PDF)');

        return self::SUCCESS;
    }
}
