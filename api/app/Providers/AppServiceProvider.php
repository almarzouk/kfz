<?php

namespace App\Providers;

use App\Domain\Analytics\Listeners\UsageMetricsListener;
use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Listeners\ConvertOccurrenceOnAppointmentBooked;
use App\Domain\Automation\Listeners\RecomputeScheduleOnServiceRecorded;
use App\Domain\Automation\Listeners\RecordAutomationAttributionOnInvoicePaid;
use App\Domain\Automation\Listeners\RunRuleEngineOnBillingEvents;
use App\Domain\Automation\Listeners\RunRuleEngineOnLifecycleEvents;
use App\Domain\Automation\Listeners\RunRuleEngineOnServiceRecorded;
use App\Domain\Automation\Listeners\RunRuleEngineOnStockBelowMinimum;
use App\Domain\Automation\Listeners\SeedStarterRecipesOnTenantProvisioned;
use App\Domain\Billing\Events\InvoiceFinalized;
use App\Domain\Billing\Events\InvoiceOverdue;
use App\Domain\Billing\Events\InvoicePaid;
use App\Domain\Inventory\Events\StockBelowMinimum;
use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Domain\Messaging\Sms\SevenIoSmsGateway;
use App\Domain\Messaging\Sms\SmsGateway;
use App\Domain\Platform\Billing\FakeStripeBillingGateway;
use App\Domain\Platform\Billing\StripeBillingGateway;
use App\Domain\Platform\Billing\StripeBillingGatewayImpl;
use App\Domain\Platform\Events\TenantProvisioned;
use App\Domain\Scheduling\Events\AppointmentBooked;
use App\Domain\Scheduling\Events\AppointmentMissed;
use App\Domain\WorkOrders\Events\WorkOrderStatusChanged;
use App\Domain\WorkOrders\Listeners\ApplyQcChecklistOnStatusTransition;
use App\Models\Company;
use App\Models\PlatformAdmin;
use App\Support\Auth\RlsAwareEloquentUserProvider;
use App\Support\Observability\BindSentryScope;
use App\Support\Observability\DegradedPath;
use App\Support\Observability\ProductionChannelMisconfigured;
use App\Support\Observability\ValidateProductionConfiguration;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StripeBillingGateway::class, function () {
            if (config('billing.stripe.fake') || app()->environment('testing')) {
                if (app()->environment('production')) {
                    throw new ProductionChannelMisconfigured('Payment', 'billing.stripe.fake');
                }

                DegradedPath::record([
                    'event' => 'gateway.resolved_fake',
                    'entity_type' => StripeBillingGateway::class,
                    'entity_id' => 'payment',
                    'reason' => 'non_production_fake',
                ]);

                return new FakeStripeBillingGateway;
            }

            return new StripeBillingGatewayImpl;
        });

        $this->app->bind(SmsGateway::class, function () {
            $useSeven = config('sms.driver') === 'seven_io' && ! app()->environment('testing');

            if (app()->environment('production') && ! $useSeven) {
                throw new ProductionChannelMisconfigured('SMS', 'sms.driver');
            }

            if ($useSeven) {
                return new SevenIoSmsGateway;
            }

            DegradedPath::record([
                'event' => 'gateway.resolved_fake',
                'entity_type' => SmsGateway::class,
                'entity_id' => 'sms',
                'reason' => 'non_production_fake',
            ]);

            return new FakeSmsGateway;
        });
    }

    public function boot(): void
    {
        BindSentryScope::register();

        if ($this->app->environment('production')) {
            app(ValidateProductionConfiguration::class)();
        }

        Cashier::useCustomerModel(Company::class);

        Auth::provider('rls-eloquent', function (Application $app, array $config): RlsAwareEloquentUserProvider {
            return new RlsAwareEloquentUserProvider($app->make(Hasher::class), $config['model']);
        });

        // Platform admins (guard `platform`). The model is bound here instead of
        // in config/auth.php so `$request->user()` keeps meaning a workshop user
        // or portal account everywhere else (static analysis reads the config).
        Auth::provider('platform-admins', function (Application $app): EloquentUserProvider {
            return new EloquentUserProvider($app->make(Hasher::class), PlatformAdmin::class);
        });

        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers());

        Event::listen(TenantProvisioned::class, UsageMetricsListener::class);
        Event::listen(TenantProvisioned::class, SeedStarterRecipesOnTenantProvisioned::class);
        Event::listen(WorkOrderStatusChanged::class, ApplyQcChecklistOnStatusTransition::class);
        Event::listen(ServiceRecorded::class, RecomputeScheduleOnServiceRecorded::class);
        Event::listen(ServiceRecorded::class, RunRuleEngineOnServiceRecorded::class);
        Event::listen(AppointmentBooked::class, ConvertOccurrenceOnAppointmentBooked::class);
        Event::listen(StockBelowMinimum::class, RunRuleEngineOnStockBelowMinimum::class);
        Event::listen(InvoiceOverdue::class, [RunRuleEngineOnBillingEvents::class, 'handleInvoiceOverdue']);
        Event::listen(InvoiceFinalized::class, [RunRuleEngineOnBillingEvents::class, 'handleInvoiceFinalized']);
        Event::listen(InvoicePaid::class, RecordAutomationAttributionOnInvoicePaid::class);
        Event::listen(InvoicePaid::class, [RunRuleEngineOnLifecycleEvents::class, 'handleInvoicePaid']);
        Event::listen(AppointmentMissed::class, [RunRuleEngineOnLifecycleEvents::class, 'handleAppointmentMissed']);
    }
}
