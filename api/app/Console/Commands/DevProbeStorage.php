<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DevProbeStorage extends Command
{
    protected $signature = 'dev:probe-storage';

    protected $description = 'Verify MinIO/S3 upload works in dev';

    public function handle(): int
    {
        $path = 'probes/'.Str::uuid().'.txt';
        $content = 'werkstattos-dev-probe-'.now()->toIso8601String();

        Storage::disk('s3')->put($path, $content);

        $read = Storage::disk('s3')->get($path);

        if ($read !== $content) {
            $this->error('MinIO probe failed: content mismatch');

            return self::FAILURE;
        }

        Storage::disk('s3')->delete($path);

        $this->info("MinIO probe OK ({$path})");

        return self::SUCCESS;
    }
}
