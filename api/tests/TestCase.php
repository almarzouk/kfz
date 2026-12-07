<?php

namespace Tests;

use App\Support\Observability\DegradedPath;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DegradedPath::resetCycle();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        if (Schema::hasTable('permissions')) {
            $this->artisan('permissions:sync');
        }

        if (Schema::hasTable('plans')) {
            $this->artisan('plans:sync');
        }
    }

    protected function sanctumCsrf(): static
    {
        $this->withCredentials()->get('/sanctum/csrf-cookie');

        return $this;
    }
}
