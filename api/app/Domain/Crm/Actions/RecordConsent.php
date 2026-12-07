<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\ConsentChanged;
use App\Domain\Crm\Support\ConsentStateResolver;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\PortalAccount;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class RecordConsent
{
    public function __construct(
        private ConsentStateResolver $consentState,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{channel: string, granted: bool, source: string, proof?: string|null}  $payload
     */
    public function execute(Customer $customer, User $actor, array $payload): CustomerConsent
    {
        return DB::transaction(function () use ($customer, $actor, $payload): CustomerConsent {
            $previousGranted = $this->consentState->isGranted($customer, $payload['channel']);

            $consent = CustomerConsent::query()->create([
                'customer_id' => $customer->id,
                'channel' => $payload['channel'],
                'granted' => $payload['granted'],
                'source' => $payload['source'],
                'proof' => $payload['proof'] ?? null,
                'changed_by_type' => 'user',
                'changed_by_id' => $actor->id,
                'created_at' => now(),
            ]);

            $this->auditLogger->log('consent_changed', $customer, [
                'before' => [
                    'channel' => $payload['channel'],
                    'granted' => $previousGranted,
                ],
                'after' => [
                    'channel' => $payload['channel'],
                    'granted' => $payload['granted'],
                    'source' => $payload['source'],
                    'proof' => $payload['proof'] ?? null,
                ],
            ]);

            ConsentChanged::dispatch($customer, $consent, $previousGranted);

            return $consent;
        });
    }

    /**
     * @param  array{channel: string, granted: bool, source: string, proof?: string|null}  $payload
     */
    public function executeSystem(Customer $customer, array $payload): CustomerConsent
    {
        return DB::transaction(function () use ($customer, $payload): CustomerConsent {
            $previousGranted = $this->consentState->isGranted($customer, $payload['channel']);

            $consent = CustomerConsent::query()->create([
                'customer_id' => $customer->id,
                'channel' => $payload['channel'],
                'granted' => $payload['granted'],
                'source' => $payload['source'],
                'proof' => $payload['proof'] ?? null,
                'changed_by_type' => 'system',
                'changed_by_id' => null,
                'created_at' => now(),
            ]);

            ConsentChanged::dispatch($customer, $consent, $previousGranted);

            return $consent;
        });
    }

    /**
     * @param  array{channel: string, granted: bool, source?: string, proof?: string|null}  $payload
     */
    public function executePortal(Customer $customer, PortalAccount $account, array $payload): CustomerConsent
    {
        return DB::transaction(function () use ($customer, $account, $payload): CustomerConsent {
            $previousGranted = $this->consentState->isGranted($customer, $payload['channel']);

            $consent = CustomerConsent::query()->create([
                'customer_id' => $customer->id,
                'channel' => $payload['channel'],
                'granted' => $payload['granted'],
                'source' => $payload['source'] ?? 'portal',
                'proof' => $payload['proof'] ?? 'Self-service im Kundenportal',
                'changed_by_type' => 'portal_account',
                'changed_by_id' => $account->id,
                'created_at' => now(),
            ]);

            ConsentChanged::dispatch($customer, $consent, $previousGranted);

            return $consent;
        });
    }
}
