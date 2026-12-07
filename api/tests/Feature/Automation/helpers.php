<?php

use App\Domain\Automation\Engine\AutomationTick;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Automation\Seeders\SeedStarterRecipes;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MessageTemplate;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;

function createOilReminderRule(Company $company): AutomationRule
{
    return withTenant($company, function () use ($company): AutomationRule {
        ensureAutomationEmailTemplate($company, 'oil_reminder_30', 'Ölservice', 'Erinnerung {{vehicle.plate}}');
        ensureAutomationEmailTemplate($company, 'oil_reminder_7', null, 'SMS {{vehicle.plate}}');

        return AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => 'Ölservice-Erinnerung',
            'recipe_key' => 'R1_oil_change',
            'is_active' => true,
            'version' => 1,
            'trigger' => [
                'type' => 'schedule.service_due',
                'service_type' => ServiceType::OilChange->value,
                'offsets_days' => [-30, -7, 14],
            ],
            'conditions' => [
                ['field' => 'vehicle.status', 'op' => 'eq', 'value' => 'active'],
                ['field' => 'customer.reachable_via', 'op' => 'any', 'value' => ['email', 'sms']],
            ],
            'steps' => [
                [
                    'offset_days' => -30,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'oil_reminder_30'],
                ],
                [
                    'offset_days' => -7,
                    'action' => 'message.send',
                    'params' => ['channel' => 'sms', 'template' => 'oil_reminder_7'],
                ],
                [
                    'offset_days' => 14,
                    'action' => 'task.create',
                    'params' => ['title' => 'Anrufen: Ölservice überfällig'],
                ],
            ],
            'goal' => [
                'type' => 'appointment.booked',
                'service_types' => [ServiceType::OilChange->value, ServiceType::Inspection->value],
                'window' => 'occurrence',
                'cancels_pending' => true,
            ],
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
                'max_msgs_per_customer_per_week' => 2,
            ],
            'attribution_days' => 30,
        ]);
    });
}

function createTireBoltRule(Company $company): AutomationRule
{
    return withTenant($company, function () use ($company): AutomationRule {
        ensureAutomationEmailTemplate(
            $company,
            'wheel_bolt_reminder',
            'Radschrauben',
            'Nachkontrolle {{vehicle.plate}} — {{booking_link}}',
        );

        return AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => 'Radschrauben-Nachkontrolle',
            'recipe_key' => 'R2_wheel_bolt',
            'is_active' => true,
            'version' => 1,
            'trigger' => [
                'type' => 'service.recorded',
                'service_type' => ServiceType::TireChange->value,
            ],
            'conditions' => [],
            'steps' => [
                [
                    'offset_days' => 3,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'wheel_bolt_reminder'],
                ],
            ],
            'goal' => null,
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
            ],
            'attribution_days' => 30,
        ]);
    });
}

function ensureAutomationEmailTemplate(
    Company $company,
    string $key,
    ?string $subject,
    string $body,
): MessageTemplate {
    return MessageTemplate::query()->firstOrCreate(
        [
            'company_id' => $company->id,
            'key' => $key,
            'channel' => 'email',
        ],
        [
            'subject' => $subject,
            'body' => $body,
            'is_recipe_default' => false,
        ],
    );
}

function createVehicleWithOilSchedule(Company $company, string $nextDueAt = '2027-07-15'): array
{
    return withTenant($company, function () use ($company, $nextDueAt): array {
        $customer = Customer::factory()->create([
            'company_id' => $company->id,
            'email' => 'kunde@example.com',
            'mobile' => '+491701234567',
        ]);

        $vehicle = Vehicle::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);

        $schedule = ServiceSchedule::query()->create([
            'company_id' => $company->id,
            'vehicle_id' => $vehicle->id,
            'service_type' => ServiceType::OilChange->value,
            'last_done_at' => '2026-07-15',
            'interval_months' => 12,
            'interval_km' => 15_000,
            'next_due_at' => $nextDueAt,
            'source' => 'default',
        ]);

        return compact('customer', 'vehicle', 'schedule');
    });
}

function runAutomationTick(Company $company, ?Carbon $asOf = null): array
{
    return withTenant($company, fn () => app(AutomationTick::class)->execute($company, $asOf));
}

function seedStarterRecipes(Company $company): void
{
    withTenant($company, fn () => app(SeedStarterRecipes::class)->execute($company));
}
