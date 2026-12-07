<?php

namespace Database\Seeders;

use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Inventory\Actions\RecordGoodsIn;
use App\Domain\People\States\AvailabilityKind;
use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\EmployeeProfile;
use App\Models\EmployeeQualification;
use App\Models\MileageLog;
use App\Models\Part;
use App\Models\StockLocation;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkshopResource;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Seeds ~50 hand-test records (customers, vehicles, work orders, Angebote, invoices).
 *
 * Idempotent: skips when the hand-test batch already exists.
 */
final class HandTestDataSeeder extends Seeder
{
    public const SOURCE = 'hand_test';

    private const TARGET_CUSTOMERS = 20;

    /** @var list<string> */
    private const FIRST_NAMES = [
        'Lukas', 'Sarah', 'Jonas', 'Laura', 'Felix', 'Nina', 'Tim', 'Mia',
        'Paul', 'Lea', 'Jan', 'Emma', 'David', 'Sophie', 'Markus', 'Clara',
        'Stefan', 'Hannah', 'Daniel', 'Lena',
    ];

    /** @var list<string> */
    private const LAST_NAMES = [
        'Fischer', 'Becker', 'Wagner', 'Hoffmann', 'Schäfer', 'Koch', 'Bauer',
        'Richter', 'Klein', 'Wolf', 'Schröder', 'Neumann', 'Schwarz', 'Zimmermann',
        'Krüger', 'Hartmann', 'Lange', 'Schmitt', 'Werner', 'Schulz',
    ];

    /** @var array<string, list<string>> */
    private const BRANDS = [
        'Volkswagen' => ['Golf', 'Passat', 'Tiguan', 'Polo'],
        'BMW' => ['320d', '118i', 'X1', '520d'],
        'Mercedes-Benz' => ['C 220', 'A 180', 'Sprinter', 'Vito'],
        'Audi' => ['A3', 'A4', 'Q3', 'Q5'],
        'Opel' => ['Corsa', 'Astra', 'Insignia', 'Mokka'],
        'Ford' => ['Focus', 'Fiesta', 'Kuga', 'Transit'],
    ];

    /** @var list<string> */
    private const JOB_TITLES = [
        'Inspektion nach Herstellervorgabe',
        'Bremsbeläge vorne erneuern',
        'Ölwechsel inkl. Filter',
        'HU / AU Vorbereitung',
        'Klimaanlage desinfizieren',
        'Stoßdämpfer prüfen',
        'Batterie testen und tauschen',
        'Reifenwechsel Sommer',
    ];

    public function run(): void
    {
        $company = $this->resolveDemoCompany();

        if ($company === null) {
            return;
        }

        Http::fake([
            '*' => Http::response("%PDF-1.4\nhand-test", 200, ['Content-Type' => 'application/pdf']),
        ]);

        $owner = User::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('email', 'demo@zunfta.de')
            ->first();

        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            $needsCustomers = Customer::query()
                ->where('company_id', $company->id)
                ->where('source', self::SOURCE)
                ->count() < self::TARGET_CUSTOMERS;

            $pairs = $this->seedCustomersAndVehicles($company);

            if ($needsCustomers) {
                $workOrders = $this->seedWorkOrders($company, $pairs, $owner);
                $this->seedQuotesAndInvoices($company, $workOrders, $owner);
                $this->seedAppointments($company, $pairs);
            }

            $this->seedInventory($company);
            $this->seedPlantafelWeek($company, $pairs);
            $this->seedTeamAndTimes($company);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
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

    /**
     * @return list<array{customer: Customer, vehicle: Vehicle}>
     */
    private function seedCustomersAndVehicles(Company $company): array
    {
        $pairs = [];

        for ($i = 0; $i < self::TARGET_CUSTOMERS; $i++) {
            $firstName = self::FIRST_NAMES[$i];
            $lastName = self::LAST_NAMES[$i];
            $email = sprintf('handtest.%02d@zunfta.de', $i + 1);

            $customer = Customer::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'email' => $email,
                ],
                [
                    'type' => 'private',
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => sprintf('05971 %06d', 600000 + $i),
                    'mobile' => sprintf('0171 %07d', 5000000 + $i),
                    'source' => self::SOURCE,
                    'tags' => ['hand-test', 'demo'],
                    'notes' => 'Hand-Test Datensatz für manuelle UI-Prüfung.',
                ],
            );

            CustomerConsent::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                    'channel' => 'email',
                ],
                [
                    'granted' => true,
                    'source' => self::SOURCE,
                    'created_at' => now()->subMonths(2),
                ],
            );

            $brand = array_keys(self::BRANDS)[$i % count(self::BRANDS)];
            $models = self::BRANDS[$brand];
            $model = $models[$i % count($models)];
            $plate = sprintf('EL-MS %03d', 601 + $i);

            $vehicle = Vehicle::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'plate' => $plate,
                ],
                [
                    'customer_id' => $customer->id,
                    'brand' => $brand,
                    'model' => $model,
                    'next_hu_at' => now()->addDays(($i * 11) % 180 + 14)->toDateString(),
                    'status' => 'active',
                ],
            );

            $km = 35000 + ($i * 4200);

            if (! MileageLog::query()->where('vehicle_id', $vehicle->id)->where('km', $km)->exists()) {
                MileageLog::query()->create([
                    'company_id' => $company->id,
                    'vehicle_id' => $vehicle->id,
                    'km' => $km,
                    'recorded_at' => now()->subDays($i % 30),
                    'source' => MileageLog::SOURCE_MANUAL,
                ]);
            }

            $pairs[] = ['customer' => $customer, 'vehicle' => $vehicle];

            if ($i % 4 === 0) {
                $secondPlate = sprintf('EL-MS %03d', 701 + intdiv($i, 4));
                $secondBrand = array_keys(self::BRANDS)[($i + 2) % count(self::BRANDS)];

                Vehicle::query()->firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'plate' => $secondPlate,
                    ],
                    [
                        'customer_id' => $customer->id,
                        'brand' => $secondBrand,
                        'model' => self::BRANDS[$secondBrand][0],
                        'next_hu_at' => now()->addMonths(6)->toDateString(),
                        'status' => 'active',
                    ],
                );
            }
        }

        return $pairs;
    }

    /**
     * @param  list<array{customer: Customer, vehicle: Vehicle}>  $pairs
     * @return list<WorkOrder>
     */
    private function seedWorkOrders(Company $company, array $pairs, ?User $owner): array
    {
        $calculator = app(WorkOrderTotalsCalculator::class);
        $statuses = [
            WorkOrderStatus::Anfrage,
            WorkOrderStatus::Diagnose,
            WorkOrderStatus::KvaVersendet,
            WorkOrderStatus::InArbeit,
            WorkOrderStatus::FertigZurAbholung,
            WorkOrderStatus::Abgeschlossen,
        ];

        $workOrders = [];

        foreach (array_slice($pairs, 0, 12) as $index => $pair) {
            $number = sprintf('A-2026-H%03d', $index + 1);

            if (WorkOrder::query()->where('company_id', $company->id)->where('number', $number)->exists()) {
                $existing = WorkOrder::query()
                    ->where('company_id', $company->id)
                    ->where('number', $number)
                    ->first();

                if ($existing !== null) {
                    $workOrders[] = $existing;
                }

                continue;
            }

            $status = $statuses[$index % count($statuses)];

            $workOrder = WorkOrder::query()->create([
                'company_id' => $company->id,
                'customer_id' => $pair['customer']->id,
                'vehicle_id' => $pair['vehicle']->id,
                'number' => $number,
                'status' => $status->value,
                'priority' => $index % 5 === 0 ? 'high' : 'normal',
                'source' => self::SOURCE,
                'created_by' => $owner?->id,
                'created_at' => now()->subDays(max(0, 12 - $index)),
                'updated_at' => now()->subDays(max(0, 10 - $index)),
            ]);

            $items = [
                WorkOrderItem::query()->create([
                    'company_id' => $company->id,
                    'work_order_id' => $workOrder->id,
                    'position' => 1,
                    'type' => WorkOrderItem::TYPE_LABOR,
                    'title' => self::JOB_TITLES[$index % count(self::JOB_TITLES)],
                    'qty' => 1 + ($index % 3) * 0.5,
                    'unit' => 'Std',
                    'unit_price_cents' => 9200 + ($index * 100),
                    'vat_rate' => 19,
                    'approval_status' => $index >= 2
                        ? WorkOrderItem::APPROVAL_PENDING
                        : WorkOrderItem::APPROVAL_NOT_REQUIRED,
                ]),
                WorkOrderItem::query()->create([
                    'company_id' => $company->id,
                    'work_order_id' => $workOrder->id,
                    'position' => 2,
                    'type' => WorkOrderItem::TYPE_PART,
                    'title' => 'Material / Ersatzteil',
                    'qty' => 1,
                    'unit' => 'Stk',
                    'unit_price_cents' => 4500 + ($index * 250),
                    'vat_rate' => 19,
                    'approval_status' => WorkOrderItem::APPROVAL_NOT_REQUIRED,
                ]),
            ];

            $workOrder->update(['totals' => $calculator->calculate($items)]);
            $workOrders[] = $workOrder->fresh(['items', 'customer', 'vehicle']);
        }

        return $workOrders;
    }

    /**
     * @param  list<WorkOrder>  $workOrders
     */
    private function seedQuotesAndInvoices(Company $company, array $workOrders, ?User $owner): void
    {
        $quoteOrders = array_slice($workOrders, 0, 8);
        $invoiceOrders = array_slice($workOrders, 6, 6);

        foreach ($quoteOrders as $index => $workOrder) {
            if ($workOrder === null || $workOrder->items->isEmpty()) {
                continue;
            }

            $document = app(CreateBillingDocumentFromWorkOrder::class)->execute(
                $company,
                $workOrder->fresh(['items', 'customer', 'vehicle']),
                BillingDocumentType::Quote,
            );

            if ($index < 6) {
                app(FinalizeBillingDocument::class)->execute(
                    $company,
                    $document->fresh(['items', 'customer', 'vehicle']),
                    $owner,
                );
            }
        }

        foreach ($invoiceOrders as $index => $workOrder) {
            if ($workOrder === null || $workOrder->items->isEmpty()) {
                continue;
            }

            $document = app(CreateBillingDocumentFromWorkOrder::class)->execute(
                $company,
                $workOrder->fresh(['items', 'customer', 'vehicle']),
                BillingDocumentType::Invoice,
            );

            if ($index < 4) {
                app(FinalizeBillingDocument::class)->execute(
                    $company,
                    $document->fresh(['items', 'customer', 'vehicle']),
                    $owner,
                );
            }
        }
    }

    /**
     * @param  list<array{customer: Customer, vehicle: Vehicle}>  $pairs
     */
    private function seedAppointments(Company $company, array $pairs): void
    {
        if (Appointment::query()->where('company_id', $company->id)->where('source', self::SOURCE)->exists()) {
            return;
        }

        $resource = WorkshopResource::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'name' => 'Hebebühne Demo',
            ],
            [
                'kind' => 'lift',
                'sort' => 0,
            ],
        );

        foreach (array_slice($pairs, 0, 8) as $index => $pair) {
            $startsAt = now()->addDays($index)->setTime(8 + ($index % 4) * 2, 0);

            Appointment::query()->create([
                'company_id' => $company->id,
                'customer_id' => $pair['customer']->id,
                'vehicle_id' => $pair['vehicle']->id,
                'resource_id' => $resource->id,
                'title' => self::JOB_TITLES[$index % count(self::JOB_TITLES)],
                'service_type' => $index % 2 === 0 ? 'inspection' : 'service',
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHours(1),
                'status' => $index === 0 ? 'bestaetigt' : 'geplant',
                'source' => self::SOURCE,
            ]);
        }
    }

    private function seedInventory(Company $company): void
    {
        if (Part::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $location = StockLocation::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'HL'],
            ['name' => 'Hauptlager', 'sort' => 0],
        );

        $catalog = [
            ['sku' => 'OEL-5W30', 'name' => 'Motoröl 5W-30 5L', 'min' => 4, 'qty' => 14, 'buy' => 1890, 'sell' => 3490],
            ['sku' => 'FLT-OEL', 'name' => 'Ölfilter', 'min' => 6, 'qty' => 22, 'buy' => 450, 'sell' => 1290],
            ['sku' => 'BRK-V-GOLF', 'name' => 'Bremsbeläge vorn Golf', 'min' => 2, 'qty' => 8, 'buy' => 2100, 'sell' => 4890],
            ['sku' => 'BRK-SCHB', 'name' => 'Bremsscheibe vorn', 'min' => 2, 'qty' => 1, 'buy' => 3200, 'sell' => 6900],
            ['sku' => 'BAT-70AH', 'name' => 'Starterbatterie 70Ah', 'min' => 2, 'qty' => 5, 'buy' => 7800, 'sell' => 12900],
            ['sku' => 'WPR-SET', 'name' => 'Wischerblätter Set', 'min' => 4, 'qty' => 11, 'buy' => 900, 'sell' => 2490],
            ['sku' => 'KLIMA-GAS', 'name' => 'Kältemittel R1234yf', 'min' => 1, 'qty' => 3, 'buy' => 4500, 'sell' => 8900],
            ['sku' => 'REIF-17', 'name' => 'Sommerreifen 225/45 R17', 'min' => 4, 'qty' => 16, 'buy' => 5400, 'sell' => 9900],
        ];

        foreach ($catalog as $row) {
            $part = Part::query()->create([
                'company_id' => $company->id,
                'sku' => $row['sku'],
                'name' => $row['name'],
                'unit' => 'Stk',
                'purchase_price_cents' => $row['buy'],
                'sale_price_cents' => $row['sell'],
                'min_stock' => $row['min'],
                'target_stock' => $row['qty'],
                'is_stocked' => true,
                'active' => true,
            ]);

            app(RecordGoodsIn::class)->execute($company, [
                'part_id' => $part->id,
                'location_id' => $location->id,
                'qty' => $row['qty'],
                'unit_cost_cents' => $row['buy'],
                'reference' => 'SEED',
            ]);
        }
    }

    /**
     * @param  list<array{customer: Customer, vehicle: Vehicle}>  $pairs
     */
    private function seedPlantafelWeek(Company $company, array $pairs): void
    {
        $lifts = [
            WorkshopResource::query()->firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Hebebühne 1'],
                ['kind' => 'lift', 'capacity' => 1, 'active' => true, 'sort' => 0],
            ),
            WorkshopResource::query()->firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Hebebühne 2'],
                ['kind' => 'lift', 'capacity' => 1, 'active' => true, 'sort' => 1],
            ),
        ];

        $weekStart = now()->startOfDay();
        $weekEnd = now()->addDays(7)->endOfDay();

        if (Appointment::query()
            ->where('company_id', $company->id)
            ->where('starts_at', '<', $weekEnd)
            ->where('ends_at', '>', $weekStart)
            ->exists()) {
            return;
        }

        if ($pairs === []) {
            return;
        }

        $slots = [
            [0, 9, 0, 10, 30, 'HU / AU'],
            [0, 13, 0, 14, 30, 'Inspektion'],
            [1, 8, 0, 9, 30, 'Ölwechsel'],
            [1, 11, 0, 12, 0, 'Diagnose'],
            [2, 9, 30, 11, 0, 'Bremsen'],
            [3, 10, 0, 12, 0, 'Klimaservice'],
            [4, 8, 30, 10, 0, 'Reifenwechsel'],
            [5, 14, 0, 15, 30, 'Batterie prüfen'],
        ];

        foreach ($slots as $index => [$dayOffset, $startH, $startM, $endH, $endM, $title]) {
            $pair = $pairs[$index % count($pairs)];
            $startsAt = now()->startOfDay()->addDays($dayOffset)->setTime($startH, $startM);

            Appointment::query()->create([
                'company_id' => $company->id,
                'customer_id' => $pair['customer']->id,
                'vehicle_id' => $pair['vehicle']->id,
                'resource_id' => $lifts[$index % 2]->id,
                'title' => $title,
                'service_type' => $index % 2 === 0 ? 'inspection' : 'service',
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->setTime($endH, $endM),
                'status' => $index === 0 ? 'bestaetigt' : 'geplant',
                'source' => self::SOURCE,
            ]);
        }
    }

    private function seedTeamAndTimes(Company $company): void
    {
        $colors = ['#4c4ee0', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
        $employees = [];

        $users = User::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->orderBy('email')
            ->get();

        foreach ($users as $index => $user) {
            $parts = preg_split('/\s+/', trim($user->name)) ?: ['Team'];
            $firstName = $parts[0] ?? 'Team';
            $lastName = $parts[1] ?? $firstName;

            $profile = EmployeeProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'company_id' => $company->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => sprintf('0171 %07d', 2100000 + $index),
                    'employment_start' => now()->subYears(3)->addMonths($index)->toDateString(),
                    'weekly_hours' => 40,
                    'hourly_cost_cents' => 2600 + ($index * 200),
                    'hourly_bill_cents' => 6900,
                    'color' => $colors[$index % count($colors)],
                    'active' => true,
                ],
            );
            $profile->setRelation('user', $user);
            $employees[] = $profile;
        }

        $employees[] = EmployeeProfile::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'first_name' => 'Nils',
                'last_name' => 'Azubi',
            ],
            [
                'phone' => '0171 2991000',
                'employment_start' => now()->subMonths(8)->toDateString(),
                'weekly_hours' => 35,
                'hourly_cost_cents' => 1400,
                'hourly_bill_cents' => 3900,
                'color' => '#64748b',
                'active' => true,
            ],
        );

        $this->seedTeamQualifications($employees);
        $this->seedTeamTimes($company, $employees);
    }

    /**
     * @param  list<EmployeeProfile>  $employees
     */
    private function seedTeamQualifications(array $employees): void
    {
        foreach ($employees as $employee) {
            $email = $employee->user?->email;

            if ($email === 'mechanic@zunfta.de' || $employee->last_name === 'Hoffmann' || $employee->last_name === 'Mechaniker') {
                EmployeeQualification::query()->firstOrCreate(
                    ['employee_id' => $employee->id, 'type' => 'au_berechtigung'],
                    [
                        'label' => 'AU-Berechtigung',
                        'issued_at' => now()->subYear()->toDateString(),
                        'expires_at' => now()->addDays(8)->toDateString(),
                    ],
                );
            }

            if ($email === 'berater@zunfta.de' || $employee->last_name === 'Richter' || $employee->last_name === 'Berater') {
                EmployeeQualification::query()->firstOrCreate(
                    ['employee_id' => $employee->id, 'type' => 'meister'],
                    [
                        'label' => 'Kfz-Meister',
                        'issued_at' => now()->subYears(4)->toDateString(),
                        'expires_at' => now()->addYears(2)->toDateString(),
                    ],
                );
            }
        }

        $office = collect($employees)->first(
            fn (EmployeeProfile $employee): bool => $employee->user?->email === 'office@zunfta.de'
                || $employee->last_name === 'Klein'
                || $employee->last_name === 'Büro',
        );

        if ($office !== null) {
            Availability::query()->firstOrCreate(
                [
                    'employee_id' => $office->id,
                    'kind' => AvailabilityKind::Vacation->value,
                    'starts_on' => now()->addDays(10)->toDateString(),
                ],
                [
                    'ends_on' => now()->addDays(14)->toDateString(),
                    'note' => 'Herbsturlaub',
                ],
            );
        }
    }

    /**
     * @param  list<EmployeeProfile>  $employees
     */
    private function seedTeamTimes(Company $company, array $employees): void
    {
        if (TimeEntry::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $workOrder = WorkOrder::query()
            ->where('company_id', $company->id)
            ->orderBy('number')
            ->first();

        foreach ($employees as $employeeIndex => $employee) {
            $day = now()->startOfMonth()->startOfDay();
            $today = now()->startOfDay();
            $weekdayIndex = 0;

            while ($day->lt($today)) {
                if (! $day->isWeekend()) {
                    $skipBreak = $employeeIndex === 0 && $weekdayIndex === 2;
                    $this->seedDayEntries($employee, $workOrder, $day, $skipBreak);
                    $weekdayIndex++;
                }

                $day = $day->copy()->addDay();
            }
        }
    }

    private function seedDayEntries(
        EmployeeProfile $employee,
        ?WorkOrder $workOrder,
        Carbon $day,
        bool $skipBreak,
    ): void {
        TimeEntry::query()->create([
            'employee_id' => $employee->id,
            'kind' => TimeEntryKind::Attendance,
            'started_at' => $day->copy()->setTime(7, 30),
            'ended_at' => $day->copy()->setTime(16, 30),
            'source' => TimeEntrySource::Kiosk,
        ]);

        if (! $skipBreak) {
            TimeEntry::query()->create([
                'employee_id' => $employee->id,
                'kind' => TimeEntryKind::Break,
                'started_at' => $day->copy()->setTime(12, 0),
                'ended_at' => $day->copy()->setTime(12, 30),
                'source' => TimeEntrySource::Kiosk,
            ]);
        }

        TimeEntry::query()->create([
            'employee_id' => $employee->id,
            'kind' => TimeEntryKind::Work,
            'work_order_id' => $workOrder?->id,
            'started_at' => $day->copy()->setTime(8, 0),
            'ended_at' => $day->copy()->setTime($skipBreak ? 16 : 12, 0),
            'source' => TimeEntrySource::Mobile,
        ]);

        if (! $skipBreak) {
            TimeEntry::query()->create([
                'employee_id' => $employee->id,
                'kind' => TimeEntryKind::Work,
                'work_order_id' => $workOrder?->id,
                'started_at' => $day->copy()->setTime(12, 30),
                'ended_at' => $day->copy()->setTime(16, 0),
                'source' => TimeEntrySource::Mobile,
            ]);
        }
    }
}
