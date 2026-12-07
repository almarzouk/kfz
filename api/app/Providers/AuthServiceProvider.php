<?php

namespace App\Providers;

use App\Policies\CustomerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    protected $policies = [
        // Domain models register here as modules ship (T15+).
    ];

    public function boot(): void
    {
        Gate::define('customers.viewAny', [CustomerPolicy::class, 'viewAny']);
        Gate::define('customers.view', [CustomerPolicy::class, 'view']);
        Gate::define('customers.create', [CustomerPolicy::class, 'create']);
        Gate::define('customers.update', [CustomerPolicy::class, 'update']);
        Gate::define('customers.delete', [CustomerPolicy::class, 'delete']);
        Gate::define('customers.gdpr_erase', [CustomerPolicy::class, 'eraseGdpr']);
        Gate::define('customers.export', [CustomerPolicy::class, 'export']);
    }
}
