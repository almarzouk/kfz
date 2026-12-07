<?php

namespace App\Domain\Portal\Gdpr;

use App\Models\Communication;
use App\Models\Customer;
use App\Models\PortalAccount;
use App\Models\PortalDeletionRequest;
use App\Models\PortalToken;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AnonymizeCustomer
{
    public function execute(Customer $customer): Customer
    {
        return DB::transaction(function () use ($customer): Customer {
            $token = 'anon-'.Str::lower(Str::random(8));

            $customer->update([
                'salutation' => null,
                'first_name' => 'Anonym',
                'last_name' => 'Kunde',
                'company_name' => null,
                'contact_person' => null,
                'email' => null,
                'phone' => null,
                'mobile' => null,
                'address' => null,
                'notes' => null,
                'tags' => [],
                'external_id' => null,
                'anonymized_at' => now(),
            ]);

            Vehicle::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'vin' => null,
                    'notes' => null,
                ]);

            WorkOrder::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'customer_wishes' => null,
                    'internal_notes' => null,
                ]);

            Communication::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'subject' => 'Anonymisiert',
                    'body_preview' => 'Anonymisiert',
                    'error' => null,
                ]);

            PortalAccount::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'email' => $token.'@anonymized.local',
                    'name' => 'Anonymisiert',
                ]);

            PortalToken::query()
                ->whereIn(
                    'portal_account_id',
                    PortalAccount::query()->where('customer_id', $customer->id)->pluck('id'),
                )
                ->update(['consumed_at' => now()]);

            PortalDeletionRequest::query()
                ->where('customer_id', $customer->id)
                ->where('status', PortalDeletionRequest::STATUS_PENDING)
                ->update([
                    'status' => PortalDeletionRequest::STATUS_COMPLETED,
                    'processed_at' => now(),
                ]);

            return $customer->fresh() ?? $customer;
        });
    }
}
