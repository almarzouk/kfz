<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Platform\OnboardingChecklist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds demo CRM + vehicle data for the dev-login tenant.
 */
final class DevDemoDataSeeder extends Seeder
{
    /** @var list<array<string, mixed>> */
    private const CUSTOMERS = [
        [
            'type' => 'private',
            'first_name' => 'Anna',
            'last_name' => 'Meyer',
            'email' => 'anna.meyer@example.com',
            'phone' => '05971 123456',
            'mobile' => '0171 2345678',
            'vehicle' => [
                'plate' => 'EL-KA 100',
                'hsn' => '0603',
                'tsn' => 'BJM',
                'brand' => 'Volkswagen',
                'model' => 'Golf VII',
                'variant' => '1.6 TDI',
                'vin' => '1HGCM82633A004352',
                'km' => 143210,
            ],
        ],
        [
            'type' => 'private',
            'first_name' => 'Max',
            'last_name' => 'Schmidt',
            'email' => 'max.schmidt@example.com',
            'phone' => '05971 234567',
            'vehicle' => [
                'plate' => 'EL-KA 200',
                'brand' => 'BMW',
                'model' => '320d',
                'km' => 89200,
            ],
        ],
        [
            'type' => 'business',
            'company_name' => 'Emsland Logistik GmbH',
            'contact_person' => 'Sandra Keller',
            'email' => 's.keller@emsland-logistik.example',
            'phone' => '05971 345678',
            'vehicle' => [
                'plate' => 'EL-KA 300',
                'brand' => 'Mercedes-Benz',
                'model' => 'Sprinter',
                'km' => 221400,
            ],
        ],
        [
            'type' => 'private',
            'first_name' => 'Erika',
            'last_name' => 'Mustermann',
            'email' => 'erika@example.com',
            'mobile' => '0172 9876543',
            'vehicle' => [
                'plate' => 'EL-KA 400',
                'brand' => 'Opel',
                'model' => 'Corsa',
                'km' => 45600,
            ],
        ],
        [
            'type' => 'private',
            'first_name' => 'Thomas',
            'last_name' => 'Weber',
            'email' => 'thomas.weber@example.com',
            'phone' => '05971 456789',
            'vehicle' => [
                'plate' => 'EL-KA 500',
                'hsn' => '0588',
                'tsn' => 'AHT',
                'brand' => 'BMW',
                'model' => '320d',
                'km' => 67800,
            ],
        ],
        [
            'type' => 'private',
            'first_name' => 'Julia',
            'last_name' => 'Brandt',
            'email' => 'julia.brandt@example.com',
            'phone' => '05971 567890',
            'vehicle' => null,
        ],
    ];

    public function run(): void
    {
        $company = $this->resolveDemoCompany();

        if ($company === null) {
            return;
        }

        DB::transaction(function () use ($company): void {
            foreach (self::CUSTOMERS as $row) {
                $customer = Customer::query()->firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'email' => $row['email'],
                    ],
                    [
                        'type' => $row['type'],
                        'first_name' => $row['first_name'] ?? null,
                        'last_name' => $row['last_name'] ?? null,
                        'company_name' => $row['company_name'] ?? null,
                        'contact_person' => $row['contact_person'] ?? null,
                        'phone' => $row['phone'] ?? null,
                        'mobile' => $row['mobile'] ?? null,
                        'source' => 'seed',
                        'tags' => ['demo'],
                    ],
                );

                if (! CustomerConsent::query()
                    ->where('customer_id', $customer->id)
                    ->where('channel', 'email')
                    ->exists()) {
                    CustomerConsent::query()->create([
                        'company_id' => $company->id,
                        'customer_id' => $customer->id,
                        'channel' => 'email',
                        'granted' => true,
                        'source' => 'seed',
                        'created_at' => now(),
                    ]);
                }

                $vehicleData = $row['vehicle'] ?? null;

                if (! is_array($vehicleData)) {
                    continue;
                }

                $vehicle = Vehicle::query()->firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'plate' => $vehicleData['plate'],
                    ],
                    [
                        'customer_id' => $customer->id,
                        'hsn' => $vehicleData['hsn'] ?? null,
                        'tsn' => $vehicleData['tsn'] ?? null,
                        'brand' => $vehicleData['brand'] ?? null,
                        'model' => $vehicleData['model'] ?? null,
                        'variant' => $vehicleData['variant'] ?? null,
                        'vin' => $vehicleData['vin'] ?? null,
                        'next_hu_at' => now()->addMonths(4)->toDateString(),
                        'status' => 'active',
                    ],
                );

                if (
                    isset($vehicleData['km'])
                    && ! MileageLog::query()->where('vehicle_id', $vehicle->id)->exists()
                ) {
                    MileageLog::query()->create([
                        'company_id' => $company->id,
                        'vehicle_id' => $vehicle->id,
                        'km' => $vehicleData['km'],
                        'recorded_at' => now()->subDays(3),
                        'source' => MileageLog::SOURCE_MANUAL,
                    ]);
                }
            }

            $this->completeOnboarding($company);
        });
    }

    private function resolveDemoCompany(): ?Company
    {
        $owner = User::withoutCompanyScope()
            ->where('email', 'demo@zunfta.de')
            ->first();

        if ($owner === null) {
            return null;
        }

        return Company::query()->find($owner->company_id);
    }

    private function completeOnboarding(Company $company): void
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $onboarding = OnboardingChecklist::initialState();

        foreach ($onboarding['steps'] as $key => $step) {
            $onboarding['steps'][$key] = [
                'completed' => true,
                'completed_at' => now()->toIso8601String(),
            ];
        }

        $onboarding['completed'] = true;
        $settings['onboarding'] = $onboarding;

        $company->update([
            'settings' => $settings,
            'onboarded_at' => $company->onboarded_at ?? now(),
        ]);
    }
}
