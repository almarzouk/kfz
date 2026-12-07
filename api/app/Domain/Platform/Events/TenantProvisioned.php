<?php

namespace App\Domain\Platform\Events;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TenantProvisioned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Company $company,
        public User $owner,
    ) {}
}
