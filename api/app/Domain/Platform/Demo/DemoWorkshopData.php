<?php

namespace App\Domain\Platform\Demo;

use App\Domain\Automation\Attribution\RecordAutomationAttribution;
use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Events\InvoiceFinalized;
use App\Domain\Billing\Events\InvoiceOverdue;
use App\Domain\Billing\Events\InvoicePaid;
use App\Domain\Billing\Events\QuoteSent;
use App\Domain\Billing\Payments\RecordPayment;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\Appointment;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\InspectionReport;
use App\Models\MileageLog;
use App\Models\Payment;
use App\Models\PortalAccount;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderStatusEvent;
use App\Models\WorkshopResource;
use App\Support\Sequences\WorkOrderNumberAllocator;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Generates the demo workshop's business data: ~100 customers with vehicles,
 * work orders, quotes, invoices, payments, appointments and inspection
 * reports spread over the last 24 months. Deterministic for a given seed.
 *
 * Must run inside the demo company's tenant context.
 */
final class DemoWorkshopData
{
    /** Tables wiped on reset, in FK-safe order (billing before work orders/customers). */
    private const WIPE_TABLES = [
        'time_entries',
        'subscription_redemptions',
        'subscription_period_invoices',
        'customer_subscriptions',
        'subscription_products',
        'tire_storages',
        'stock_movements',
        'stock_levels',
        'parts',
        'stock_locations',
        'automation_executions',
        'appointments',
        'automation_occurrences',
        'communications',
        'billing_documents',
        'work_orders',
        'customers',
        'resources',
    ];

    /** Service types that a starter recipe reminds of. */
    private const REMINDED_BY = [
        'oil_change' => 'R1_oil_change',
        'hu_au' => 'R3_hu_reminder',
        'inspection' => 'R4_inspection',
        'ac_service' => 'R8_ac_service',
    ];

    /** Open work orders currently on the board (one slot each). */
    private const ACTIVE_STATUSES = [
        WorkOrderStatus::Anfrage,
        WorkOrderStatus::FahrzeugAngenommen,
        WorkOrderStatus::Diagnose,
        WorkOrderStatus::KvaVersendet,
        WorkOrderStatus::FreigabeErhalten,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::Qualitaetskontrolle,
        WorkOrderStatus::FertigZurAbholung,
        WorkOrderStatus::Anfrage,
        WorkOrderStatus::FahrzeugAngenommen,
        WorkOrderStatus::Diagnose,
        WorkOrderStatus::KvaVersendet,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::FertigZurAbholung,
        WorkOrderStatus::FertigZurAbholung,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::FahrzeugAngenommen,
        WorkOrderStatus::Diagnose,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::KvaVersendet,
        WorkOrderStatus::FreigabeErhalten,
    ];

    /** Orders whose car stands in the hall: they get today's lift slots. */
    private const IN_HALL = [
        WorkOrderStatus::FahrzeugAngenommen,
        WorkOrderStatus::Diagnose,
        WorkOrderStatus::FreigabeErhalten,
        WorkOrderStatus::InArbeit,
        WorkOrderStatus::Qualitaetskontrolle,
    ];

    private const TIMEZONE = 'Europe/Berlin';

    /** The hall is planned from a month ago to three weeks ahead. */
    private const SCHEDULE_DAYS_BACK = 22;

    private const SCHEDULE_DAYS_AHEAD = 15;

    /** Working days with clocked hours, about two months. */
    private const CLOCKED_DAYS = 42;

    private Randomizer $random;

    private Carbon $now;

    /** @var array<string, true> */
    private array $plates = [];

    /** @var array<string, int> */
    private array $odometer = [];

    /** @var list<WorkshopResource> */
    private array $lifts = [];

    /** @var array<string, list<array{0: int, 1: int}>> taken minutes per lift */
    private array $busy = [];

    /** @var array<string, true> vehicles that already have a slot in the planned weeks */
    private array $planned = [];

    private ?User $advisor = null;

    private ?User $mechanic = null;

    private ?User $office = null;

    public function __construct(
        private readonly WorkOrderNumberAllocator $workOrderNumbers,
        private readonly WorkOrderTotalsCalculator $totals,
        private readonly CreateBillingDocumentFromWorkOrder $createDocument,
        private readonly FinalizeBillingDocument $finalizeDocument,
        private readonly RecordPayment $recordPayment,
        private readonly RecordAutomationAttribution $recordAttribution,
        private readonly DemoStoreRooms $storeRooms,
        private readonly DemoTimeClock $timeClock,
    ) {}

    public function isSeeded(Company $company): bool
    {
        return Customer::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('source', DemoWorkshop::SOURCE)
            ->count() >= $this->customerTarget();
    }

    public function wipe(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            foreach (self::WIPE_TABLES as $table) {
                DB::table($table)->where('company_id', $company->id)->delete();
            }

            DB::table('tenant_counters')
                ->where('company_id', $company->id)
                ->where('counter_key', 'like', 'work_order_%')
                ->delete();
            DB::table('document_counters')->where('company_id', $company->id)->delete();
        });

        Storage::disk('invoices_archive')->deleteDirectory($company->id);
        Storage::disk((string) config('filesystems.uploads_disk', 'documents'))->deleteDirectory($company->id);
    }

    public function seed(Company $company): void
    {
        $this->random = new Randomizer(new Mt19937((int) config('kfz_demo.random_seed', 20260101)));
        // Full hours: slots stay on the grid, and two runs in a row give the same schedule.
        $this->now = now()->copy()->startOfHour();
        $this->plates = [];
        $this->odometer = [];
        $this->busy = [];
        $this->planned = [];

        if (! (bool) config('kfz_demo.render_pdfs', false)) {
            $gotenberg = rtrim((string) config('services.gotenberg.url'), '/');
            Http::fake([
                $gotenberg.'/*' => Http::response(
                    DemoPlaceholderPdf::make([
                        (string) config('kfz_demo.company.name'),
                        'Demo-Beleg (Platzhalter-PDF)',
                        'Die Belegvorschau in der Anwendung zeigt das echte Layout.',
                    ]),
                    200,
                    ['Content-Type' => 'application/pdf'],
                ),
            ]);
        }

        Event::fakeFor(function () use ($company): void {
            DB::transaction(function () use ($company): void {
                $this->loadStaff();
                $this->lifts = $this->createResources();

                $visits = $this->createCustomersAndPlanVisits($company);

                usort($visits, fn (array $a, array $b): int => $a['at']->getTimestamp() <=> $b['at']->getTimestamp());

                foreach ($visits as $visit) {
                    $this->createVisit($company, $visit);
                }

                $this->createHallSchedule();
                $this->storeRooms->seed($this->random, $this->now);
                $this->timeClock->seed(
                    $this->random,
                    array_map(fn (int $back): Carbon => $this->workday(-$back), range(1, self::CLOCKED_DAYS)),
                    $this->mechanic,
                );
            });
        }, [InvoiceFinalized::class, QuoteSent::class, InvoicePaid::class, InvoiceOverdue::class]);
    }

    private function customerTarget(): int
    {
        return max(1, (int) config('kfz_demo.customers', 100));
    }

    private function loadStaff(): void
    {
        $this->advisor = $this->userFor('service_advisor');
        $this->mechanic = $this->userFor('mechanic');
        $this->office = $this->userFor('office');
    }

    private function userFor(string $role): ?User
    {
        $email = config("kfz_demo.accounts.{$role}.email");

        return is_string($email) ? User::query()->where('email', $email)->first() : null;
    }

    /** @return list<WorkshopResource> */
    private function createResources(): array
    {
        $resources = [];

        foreach (['Hebebühne 1', 'Hebebühne 2', 'Hebebühne 3', 'Achsvermessung'] as $sort => $name) {
            $resources[] = WorkshopResource::query()->create([
                'name' => $name,
                'kind' => 'lift',
                'capacity' => 1,
                'active' => true,
                'sort' => $sort,
            ]);
        }

        return $resources;
    }

    /**
     * @return list<array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}>
     */
    private function createCustomersAndPlanVisits(Company $company): array
    {
        $visits = [];
        $target = $this->customerTarget();
        $activeSlots = self::ACTIVE_STATUSES;
        $plannedSlots = 6;

        for ($i = 0; $i < $target; $i++) {
            $since = $this->randomDate($this->now->copy()->subMonths((int) config('kfz_demo.months', 24)), $this->now->copy()->subDays(21));
            $customer = $this->at($since, fn (): Customer => $this->createCustomer($i));

            if ($i === 0) {
                PortalAccount::query()->create([
                    'customer_id' => $customer->id,
                    'email' => $customer->email,
                    'name' => trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')),
                ]);
            }

            $vehicleCount = $customer->type === 'business' ? $this->int(2, 3) : ($this->chance(28) ? 2 : 1);

            for ($v = 0; $v < $vehicleCount; $v++) {
                $vehicle = $this->at($since, fn (): Vehicle => $this->createVehicle($customer));

                foreach ($this->visitDates($since) as $at) {
                    $visits[] = [
                        'at' => $at,
                        'customer' => $customer,
                        'vehicle' => $vehicle,
                        'jobs' => $this->pickJobs(),
                        'status' => $this->pastStatus(),
                        'kind' => 'past',
                    ];
                }

                if ($activeSlots !== [] && $this->chance(18)) {
                    $status = array_shift($activeSlots);
                    $activeAt = $this->now->copy()->subDays($this->int(0, 6))->setTime($this->int(7, 11), 30);
                    $visits[] = [
                        'at' => $activeAt->greaterThan($this->now) ? $this->now->copy()->subHour() : $activeAt,
                        'customer' => $customer,
                        'vehicle' => $vehicle,
                        'jobs' => $this->pickJobs(),
                        'status' => $status,
                        'kind' => 'active',
                    ];
                } elseif ($plannedSlots > 0 && $this->chance(6)) {
                    $plannedSlots--;
                    $visits[] = [
                        'at' => $this->now->copy()->subDays($this->int(1, 3))->setTime(10, 0),
                        'customer' => $customer,
                        'vehicle' => $vehicle,
                        'jobs' => $this->pickJobs(),
                        'status' => WorkOrderStatus::TerminGeplant,
                        'kind' => 'planned',
                    ];
                }
            }
        }

        return $visits;
    }

    private function createCustomer(int $index): Customer
    {
        $city = $this->pick(DemoCatalog::CITIES);
        $business = $index % 7 === 3;
        $female = $this->chance(48);
        $first = $this->pick($female ? DemoCatalog::FIRST_NAMES_FEMALE : DemoCatalog::FIRST_NAMES_MALE);
        $last = $this->pick(DemoCatalog::LAST_NAMES);
        $domain = $index % 2 === 0 ? 'example.de' : 'example.com';
        $local = $this->asciiSlug($first.'.'.$last).'.'.($index + 1);

        if ($index === 0) {
            $email = (string) config('kfz_demo.portal.email', 'kundenportal.demo@example.com');
        } elseif ($business) {
            $email = 'kontakt.'.$this->asciiSlug($last).'-'.($index + 1).'@'.$domain;
        } else {
            $email = $local.'@'.$domain;
        }

        $attributes = [
            'type' => $business ? 'business' : 'private',
            'email' => $email,
            'phone' => $city['area_code'].' '.$this->int(10000, 989999),
            'mobile' => $this->pick(DemoCatalog::MOBILE_PREFIXES).' '.$this->int(1000000, 9999999),
            'address' => [
                'street' => $this->pick(DemoCatalog::STREETS).' '.$this->int(1, 148),
                'postal_code' => $city['postal_code'],
                'city' => $city['city'],
            ],
            'preferred_channel' => $this->pick(['email', 'email', 'phone', 'sms', 'whatsapp']),
            'tags' => array_values(array_filter([
                'demo',
                $business ? 'Firmenkunde' : null,
                $this->chance(20) ? 'Stammkunde' : null,
            ])),
            'notes' => $this->chance(15) ? 'Bevorzugt Termine am Vormittag.' : null,
            'source' => DemoWorkshop::SOURCE,
        ];

        if ($business) {
            $attributes += [
                'company_name' => $last.' '.$this->pick(DemoCatalog::BUSINESS_SUFFIXES),
                'contact_person' => $first.' '.$last,
                'vat_id' => 'DE'.$this->int(100000000, 999999999),
            ];
        } else {
            $attributes += [
                'salutation' => $female ? 'Frau' : 'Herr',
                'first_name' => $first,
                'last_name' => $last,
            ];
        }

        $customer = Customer::query()->create($attributes);

        if ($this->chance(80)) {
            CustomerConsent::query()->create([
                'customer_id' => $customer->id,
                'channel' => 'email',
                'granted' => true,
                'source' => DemoWorkshop::SOURCE,
                'created_at' => now(),
            ]);
        }

        return $customer;
    }

    private function createVehicle(Customer $customer): Vehicle
    {
        $brand = $this->pick(array_keys(DemoCatalog::VEHICLES));
        [$model, $variant, $hsn, $tsn, $fuel, $kw, $vinPrefix, $oil, $tire] = $this->pick(DemoCatalog::VEHICLES[$brand]);
        $address = is_array($customer->address) ? $customer->address : [];
        $plateCode = 'EL';

        foreach (DemoCatalog::CITIES as $city) {
            if ($city['city'] === ($address['city'] ?? null)) {
                $plateCode = $city['plate'];
            }
        }

        $firstRegistration = $this->now->copy()->subYears($this->int(1, 14))->subDays($this->int(0, 330))->startOfDay();
        $ageYears = max(1, (int) $firstRegistration->diffInYears($this->now));
        $vehicle = Vehicle::query()->create([
            'customer_id' => $customer->id,
            'plate' => $this->uniquePlate($plateCode),
            'vin' => $this->vin($vinPrefix),
            'hsn' => $hsn,
            'tsn' => $tsn,
            'brand' => $brand,
            'model' => $model,
            'variant' => $variant,
            'first_registration' => $firstRegistration->toDateString(),
            'fuel_type' => $fuel,
            'power_kw' => $kw,
            'transmission' => $this->chance(45) ? 'Automatik' : 'Schaltgetriebe',
            'color' => $this->pick(DemoCatalog::COLORS),
            'next_hu_at' => $this->now->copy()->addDays($this->int(-25, 700))->startOfMonth()->toDateString(),
            'tire_size_front' => $tire,
            'tire_size_rear' => $tire,
            'oil_spec' => $oil === '-' ? null : $oil,
            'status' => 'active',
        ]);

        $this->odometer[$vehicle->id] = $ageYears * $this->int(9000, 21000);

        return $vehicle;
    }

    /** @return list<Carbon> */
    private function visitDates(Carbon $since): array
    {
        $count = $this->int(1, 3);
        $dates = [];

        for ($n = 0; $n < $count; $n++) {
            $dates[] = $this->randomDate($since->copy()->addDays(3), $this->now->copy()->subDays(2))
                ->setTime($this->int(7, 15), $this->pick([0, 15, 30, 45]));
        }

        return $dates;
    }

    /** @return list<int> */
    private function pickJobs(): array
    {
        $first = $this->int(0, count(DemoCatalog::JOBS) - 1);
        $jobs = [$first];

        if ($this->chance(30)) {
            $second = $this->int(0, count(DemoCatalog::JOBS) - 1);

            if ($second !== $first) {
                $jobs[] = $second;
            }
        }

        return $jobs;
    }

    private function pastStatus(): WorkOrderStatus
    {
        $roll = $this->int(1, 100);

        return match (true) {
            $roll <= 4 => WorkOrderStatus::Storniert,
            $roll <= 8 => WorkOrderStatus::Abgelehnt,
            default => WorkOrderStatus::Abgeschlossen,
        };
    }

    /**
     * @param  array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}  $visit
     */
    private function createVisit(Company $company, array $visit): void
    {
        $at = $visit['at'];
        $status = $visit['status'];
        $vehicle = $visit['vehicle'];
        $customer = $visit['customer'];
        $km = ($this->odometer[$vehicle->id] ?? 50000) + $this->int(3000, 16000);
        $this->odometer[$vehicle->id] = $km;
        $completedAt = $status === WorkOrderStatus::Abgeschlossen
            ? $at->copy()->addDays($this->int(0, 2))->setTime($this->int(14, 17), 30)
            : null;

        $workOrder = $this->at($at, function () use ($company, $visit, $status, $completedAt): WorkOrder {
            $workOrder = WorkOrder::query()->create([
                'number' => $this->workOrderNumbers->next($company),
                'customer_id' => $visit['customer']->id,
                'vehicle_id' => $visit['vehicle']->id,
                'status' => $status->value,
                'priority' => $this->chance(10) ? 'high' : 'normal',
                'source' => DemoWorkshop::SOURCE,
                'scheduled_at' => $visit['at'],
                'due_at' => $visit['at']->copy()->addDays($this->int(0, 3))->setTime(17, 0),
                'completed_at' => $completedAt,
                'customer_wishes' => $this->pick(DemoCatalog::CUSTOMER_WISHES),
                'created_by' => $this->advisor?->id,
            ]);

            WorkOrderStatusEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'from_status' => null,
                'to_status' => WorkOrderStatus::Anfrage->value,
                'user_id' => $this->advisor?->id,
                'created_at' => $visit['at'],
            ]);

            return $workOrder;
        });

        $pending = in_array($status, [WorkOrderStatus::KvaVersendet, WorkOrderStatus::Diagnose], true);
        $items = $this->createItems($workOrder, $visit['jobs'], $pending);
        $workOrder->forceFill(['totals' => $this->totals->calculate($items)])->save();

        if ($status !== WorkOrderStatus::Anfrage) {
            WorkOrderStatusEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'from_status' => WorkOrderStatus::Anfrage->value,
                'to_status' => $status->value,
                'user_id' => $this->mechanic->id ?? $this->advisor?->id,
                'created_at' => $completedAt ?? $at->copy()->addHours(2),
            ]);
        }

        if ($status !== WorkOrderStatus::TerminGeplant && $status !== WorkOrderStatus::Anfrage) {
            MileageLog::query()->create([
                'vehicle_id' => $vehicle->id,
                'km' => $km,
                'recorded_at' => $at,
                'source' => MileageLog::SOURCE_RECEPTION,
                'recorded_by' => $this->advisor?->id,
            ]);
        }

        $this->createAppointment($visit, $workOrder);

        if ($visit['kind'] !== 'planned' && $status !== WorkOrderStatus::Anfrage && ($visit['kind'] === 'active' || $this->chance(45))) {
            $this->createInspectionReport($visit, $workOrder, $km);
        }

        $total = (int) ($workOrder->totals['gross_cents'] ?? 0);
        $wantsQuote = in_array($status, [WorkOrderStatus::KvaVersendet, WorkOrderStatus::FreigabeErhalten, WorkOrderStatus::Abgelehnt], true)
            || ($total > 45000 && $this->chance(55));

        if ($wantsQuote && $status !== WorkOrderStatus::Storniert) {
            $this->createQuote($company, $workOrder, $at, $status);
        }

        if ($status === WorkOrderStatus::Abgeschlossen && $completedAt !== null) {
            $this->createInvoice($company, $workOrder, $completedAt);
            $this->createServiceRecords($visit, $workOrder, $completedAt, $km);
            $this->createReminderResult($visit, $workOrder);
        } elseif ($status === WorkOrderStatus::FertigZurAbholung) {
            $this->createInvoice($company, $workOrder, $this->now->copy()->subHours(3), pay: false);
        }

        unset($customer);
    }

    /**
     * @param  list<int>  $jobs
     * @return list<WorkOrderItem>
     */
    private function createItems(WorkOrder $workOrder, array $jobs, bool $pending): array
    {
        $items = [];
        $position = 1;

        foreach ($jobs as $jobIndex) {
            foreach (DemoCatalog::JOBS[$jobIndex]['lines'] as [$type, $title, $qty, $unit, $price]) {
                if ($type === 'labor') {
                    $qty = round($qty * $this->int(85, 125) / 100, 1);
                }

                $items[] = WorkOrderItem::query()->create([
                    'work_order_id' => $workOrder->id,
                    'position' => $position++,
                    'type' => $type,
                    'title' => $title,
                    'qty' => $qty,
                    'unit' => $unit,
                    'unit_price_cents' => $price,
                    'vat_rate' => 19,
                    'approval_status' => $pending
                        ? WorkOrderItem::APPROVAL_PENDING
                        : WorkOrderItem::APPROVAL_NOT_REQUIRED,
                ]);
            }
        }

        return $items;
    }

    /**
     * @param  array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}  $visit
     */
    private function createAppointment(array $visit, WorkOrder $workOrder): void
    {
        $job = DemoCatalog::JOBS[$visit['jobs'][0]];
        $minutes = $this->jobMinutes($job);
        $inHall = $visit['kind'] === 'active' && in_array($visit['status'], self::IN_HALL, true);

        [$startsAt, $liftId] = match (true) {
            $inHall => $this->freeSlot($this->workday(0)->setTime($this->pick([7, 7, 9, 10, 11, 13]), 30), $minutes),
            $visit['status'] === WorkOrderStatus::Anfrage => $this->freeSlot($this->workday($this->int(2, 6))->setTime($this->int(8, 15), $this->pick([0, 30])), $minutes),
            $visit['kind'] === 'planned' => $this->freeSlot($this->workday($this->int(1, 8))->setTime($this->int(8, 15), $this->pick([0, 30])), $minutes),
            default => $this->freeSlot($visit['at']->copy(), $minutes),
        };

        if ($startsAt->greaterThan($this->now->copy()->subDays(20))) {
            $this->planned[$visit['vehicle']->id] = true;
        }

        $status = match (true) {
            $visit['kind'] === 'planned' => $this->chance(50) ? 'bestaetigt' : 'geplant',
            $visit['status'] === WorkOrderStatus::Storniert => 'storniert',
            $visit['status'] === WorkOrderStatus::Anfrage => 'angefragt',
            default => 'erschienen',
        };

        Appointment::query()->create([
            'customer_id' => $visit['customer']->id,
            'vehicle_id' => $visit['vehicle']->id,
            'work_order_id' => $workOrder->id,
            'title' => $job['title'],
            'service_type' => $job['service_type'] ?? 'service',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($minutes),
            'resource_id' => $liftId,
            'assigned_user_id' => $this->chance(60) ? $this->mechanic?->id : null,
            'status' => $status,
            'source' => DemoWorkshop::SOURCE,
        ]);
    }

    /**
     * @param  array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}  $visit
     */
    private function createInspectionReport(array $visit, WorkOrder $workOrder, int $km): void
    {
        $advisor = $this->advisor;

        if ($advisor === null) {
            return;
        }

        $draft = $visit['status'] === WorkOrderStatus::FahrzeugAngenommen;
        $damages = [];

        for ($d = 0, $count = $this->int(0, 3); $d < $count; $d++) {
            $damages[] = [
                'x' => $this->int(10, 90),
                'y' => $this->int(10, 90),
                'view' => $this->pick(['front', 'rear', 'left', 'right', 'top']),
                'type' => $this->pick(['Kratzer', 'Delle', 'Steinschlag', 'Lackschaden']),
                'severity' => $this->pick(['minor', 'minor', 'moderate', 'major']),
                'media_id' => null,
            ];
        }

        $at = $visit['at']->copy()->addMinutes(10);

        $this->at($at, fn () => InspectionReport::query()->create([
            'work_order_id' => $workOrder->id,
            'vehicle_id' => $visit['vehicle']->id,
            'customer_id' => $visit['customer']->id,
            'performed_by' => $advisor->id,
            'status' => $draft ? 'draft' : 'completed',
            'mileage_km' => $km,
            'fuel_level' => $this->pick([12, 25, 38, 50, 63, 75, 88, 100]),
            'warning_lights' => $this->chance(15) ? [$this->pick(['mil', 'abs', 'oil', 'battery', 'tpms'])] : [],
            'damages' => $damages,
            'checklist' => [
                'tread_fl' => $this->int(30, 75) / 10,
                'tread_fr' => $this->int(30, 75) / 10,
                'tread_rl' => $this->int(30, 75) / 10,
                'tread_rr' => $this->int(30, 75) / 10,
                'pads_visual' => $this->pick(['ok', 'ok', 'verschlissen']),
                'wipers' => $this->pick(['ok', 'ok', 'erneuern']),
                'lights' => 'ok',
            ],
            'valuables_confirmed' => true,
            'wishes' => $workOrder->customer_wishes,
            'signed_at' => $draft ? null : $at,
            'completed_at' => $draft ? null : $at,
        ]));
    }

    private function createQuote(Company $company, WorkOrder $workOrder, Carbon $at, WorkOrderStatus $status): void
    {
        $quoteAt = $at->copy()->addHours(3);

        $quote = $this->at($quoteAt, function () use ($company, $workOrder): BillingDocument {
            $draft = $this->createDocument->execute($company, $workOrder->fresh() ?? $workOrder, BillingDocumentType::Quote);

            return $this->finalizeDocument->execute($company, $draft->fresh(['items', 'customer', 'vehicle']) ?? $draft, $this->advisor);
        });

        $decision = match ($status) {
            WorkOrderStatus::KvaVersendet => BillingDocumentStatus::Sent,
            WorkOrderStatus::Abgelehnt => BillingDocumentStatus::Declined,
            default => BillingDocumentStatus::Approved,
        };

        $quote->forceFill(['status' => $decision])->save();
    }

    private function createInvoice(Company $company, WorkOrder $workOrder, Carbon $issuedAt, bool $pay = true): void
    {
        $invoice = $this->at($issuedAt, function () use ($company, $workOrder): BillingDocument {
            $draft = $this->createDocument->execute($company, $workOrder->fresh() ?? $workOrder, BillingDocumentType::Invoice);

            return $this->finalizeDocument->execute($company, $draft->fresh(['items', 'customer', 'vehicle']) ?? $draft, $this->office ?? $this->advisor);
        });

        $gross = (int) ($invoice->totals['gross_cents'] ?? 0);
        $ageDays = (int) $issuedAt->diffInDays($this->now);

        if (! $pay || $gross <= 0) {
            return;
        }

        $roll = $this->int(1, 100);

        if ($ageDays > 45 && $roll <= 4) {
            $invoice->forceFill(['status' => BillingDocumentStatus::Overdue])->save();

            return;
        }

        if ($ageDays <= 21 && $roll <= 35) {
            return;
        }

        $method = $this->pick([Payment::METHOD_UEBERWEISUNG, Payment::METHOD_UEBERWEISUNG, Payment::METHOD_EC, Payment::METHOD_EC, Payment::METHOD_BAR]);
        $paidAt = $issuedAt->copy()->addDays($method === Payment::METHOD_UEBERWEISUNG ? $this->int(2, min(20, max(2, $ageDays))) : 0);

        if ($paidAt->greaterThan($this->now)) {
            $paidAt = $this->now->copy();
        }

        $partial = $ageDays <= 30 && $roll >= 92;

        $this->at($paidAt, fn () => $this->recordPayment->execute($invoice->fresh() ?? $invoice, [
            'method' => $method,
            'amount_cents' => $partial ? intdiv($gross, 2) : $gross,
            'paid_at' => $paidAt->toDateString(),
            'reference' => $method === Payment::METHOD_UEBERWEISUNG ? 'Überweisung '.$invoice->number : null,
        ], $this->office));
    }

    /**
     * @param  array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}  $visit
     */
    private function createServiceRecords(array $visit, WorkOrder $workOrder, Carbon $completedAt, int $km): void
    {
        foreach ($visit['jobs'] as $jobIndex) {
            $serviceType = DemoCatalog::JOBS[$jobIndex]['service_type'];

            if ($serviceType === null) {
                continue;
            }

            ServiceRecord::query()->create([
                'vehicle_id' => $visit['vehicle']->id,
                'customer_id' => $visit['customer']->id,
                'service_type' => $serviceType,
                'performed_at' => $completedAt->toDateString(),
                'mileage_km' => $km,
                'work_order_id' => $workOrder->id,
                'source' => ServiceRecord::SOURCE_WORK_ORDER,
            ]);
        }
    }

    /**
     * Some visits came from an automatic reminder: the message went out, the
     * customer booked, and the paid invoice counts for the rule.
     *
     * @param  array{at: Carbon, customer: Customer, vehicle: Vehicle, jobs: list<int>, status: WorkOrderStatus, kind: string}  $visit
     */
    private function createReminderResult(array $visit, WorkOrder $workOrder): void
    {
        $serviceType = DemoCatalog::JOBS[$visit['jobs'][0]]['service_type'];
        $recipe = self::REMINDED_BY[$serviceType ?? ''] ?? null;
        $rule = $recipe === null ? null : AutomationRule::query()->where('recipe_key', $recipe)->where('is_active', true)->first();
        $invoice = BillingDocument::query()
            ->where('work_order_id', $workOrder->id)
            ->where('type', BillingDocumentType::Invoice->value)
            ->where('status', BillingDocumentStatus::Paid->value)
            ->first();
        $appointment = Appointment::query()->where('work_order_id', $workOrder->id)->first();

        if ($rule === null || $invoice === null || $appointment === null || ! $this->chance(45)) {
            return;
        }

        $sentAt = $visit['at']->copy()->subDays($this->int(9, 25))->setTime(10, 0);

        $occurrence = $this->at($sentAt, function () use ($rule, $visit, $sentAt): AutomationOccurrence {
            $occurrence = AutomationOccurrence::query()->create([
                'rule_id' => $rule->id,
                'rule_version' => $rule->version,
                'subject_type' => 'vehicle',
                'subject_id' => $visit['vehicle']->id,
                'occurrence_key' => 'demo:'.$visit['at']->toDateString(),
                'anchor_date' => $visit['at']->toDateString(),
                'status' => AutomationOccurrence::STATUS_ACTIVE,
            ]);

            AutomationExecution::query()->create([
                'occurrence_id' => $occurrence->id,
                'step_index' => 0,
                'action' => 'message.send',
                'params' => is_array($rule->steps[0]['params'] ?? null) ? $rule->steps[0]['params'] : [],
                'planned_at' => $sentAt,
                'executed_at' => $sentAt,
                'status' => AutomationExecution::STATUS_SENT,
                'attempts' => 1,
            ]);

            return $occurrence;
        });

        $paidAt = $invoice->payments()->max('paid_at');

        $this->at(Carbon::parse($paidAt ?? $visit['at']), function () use ($occurrence, $appointment, $invoice): void {
            $occurrence->update([
                'status' => AutomationOccurrence::STATUS_CONVERTED,
                'converted_appointment_id' => $appointment->id,
            ]);
            $appointment->update(['automation_occurrence_id' => $occurrence->id]);
            $this->recordAttribution->forPaidInvoice($invoice);
        });
    }

    /**
     * Fill the lifts of the coming and the last working days, so that the
     * planning board and the hall on the start page show a believable week:
     * nearly full today, thinner towards the end of the horizon.
     */
    private function createHallSchedule(): void
    {
        if ($this->lifts === []) {
            return;
        }

        $pool = array_values(array_filter(
            Vehicle::query()->orderBy('plate')->get()->all(),
            fn (Vehicle $vehicle): bool => ! isset($this->planned[$vehicle->id]),
        ));
        $vehicles = $this->random->shuffleArray($pool);

        if ($pool === []) {
            return;
        }

        // Today first: when the pool is small, today is the day that counts.
        $offsets = [0, ...range(1, self::SCHEDULE_DAYS_AHEAD), ...range(-1, -self::SCHEDULE_DAYS_BACK)];

        foreach ($offsets as $offset) {
            // The days that lie behind show mostly the longer jobs, so that a
            // full month does not send the same car into the hall every week.
            $jobs = array_values(array_filter(
                DemoCatalog::JOBS,
                fn (array $job): bool => $offset >= 0 || $this->jobMinutes($job) >= 90 || $this->chance(35),
            ));

            $fill = match (true) {
                $offset === 0 => 92,
                $offset < 0 => 72,
                $offset <= 2 => 76,
                $offset <= 5 => 52,
                $offset <= 9 => 32,
                default => 18,
            };

            foreach ($this->lifts as $index => $lift) {
                $closing = $this->workday($offset)->setTime(17, 0);
                $cursor = $this->workday($offset)->setTime(7, 30);

                while ($cursor->lessThan($closing)) {
                    // The alignment rig takes the short jobs, the lifts take everything.
                    $job = $this->pick($index === 3
                        ? array_values(array_filter($jobs, fn (array $job): bool => $this->jobMinutes($job) <= 120))
                        : $jobs);
                    $minutes = $this->jobMinutes($job);
                    $ends = $cursor->copy()->addMinutes($minutes);

                    if ($this->isBusy($lift->id, $cursor, $ends) || $ends->greaterThan($closing)) {
                        $cursor->addMinutes(30);

                        continue;
                    }

                    if (! $this->chance($fill)) {
                        $cursor->addMinutes(60);

                        continue;
                    }

                    // Every car comes once ahead; the days behind start over when all were there.
                    if ($vehicles === [] && $offset < 0) {
                        $vehicles = $this->random->shuffleArray($pool);
                    }

                    $vehicle = array_pop($vehicles);

                    if ($vehicle === null) {
                        break;
                    }

                    $this->occupy($lift->id, $cursor, $ends);

                    Appointment::query()->create([
                        'customer_id' => $vehicle->customer_id,
                        'vehicle_id' => $vehicle->id,
                        'title' => $job['title'],
                        'service_type' => $job['service_type'] ?? 'service',
                        'starts_at' => $cursor->copy()->utc(),
                        'ends_at' => $ends->copy()->utc(),
                        'resource_id' => $lift->id,
                        'assigned_user_id' => $this->chance(55) ? $this->mechanic?->id : null,
                        'status' => $offset < 0 ? 'erschienen' : ($this->chance(70) ? 'bestaetigt' : 'geplant'),
                        'source' => DemoWorkshop::SOURCE,
                        'notes' => $this->chance(30) ? 'Kunde wartet vor Ort.' : null,
                    ]);

                    $cursor = $ends->copy()->addMinutes($this->pick([0, 15, 30]));
                }
            }
        }
    }

    /** @param  array{lines: list<array{0: string, 1: string, 2: float|int, 3: string, 4: int}>}  $job */
    private function jobMinutes(array $job): int
    {
        $hours = array_sum(array_map(
            static fn (array $line): float => $line[0] === 'labor' ? (float) $line[2] : 0.0,
            $job['lines'],
        ));

        return max(45, (int) ceil($hours * 4) * 15);
    }

    /** Midnight (local time) of the working day $offset days away; 0 is today or the next working day. */
    private function workday(int $offset): Carbon
    {
        $day = $this->now->copy()->setTimezone(self::TIMEZONE)->startOfDay();

        while (! $this->isWorkday($day)) {
            $day->addDay();
        }

        for ($left = abs($offset); $left > 0;) {
            $day->addDays($offset <=> 0);
            $left -= $this->isWorkday($day) ? 1 : 0;
        }

        return $day;
    }

    /** Monday to Friday without the public holidays of Lower Saxony. */
    private function isWorkday(Carbon $day): bool
    {
        if ($day->isWeekend() || in_array($day->format('m-d'), ['01-01', '05-01', '10-03', '10-31', '12-25', '12-26'], true)) {
            return false;
        }

        $year = $day->year;
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $e = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $d - $c % 4) % 7;
        $f = $d + $e - 7 * intdiv($a + 11 * $d + 22 * $e, 451) + 114;
        $easter = Carbon::parse(sprintf('%04d-%02d-%02d', $year, intdiv($f, 31), $f % 31 + 1), self::TIMEZONE);

        return ! in_array(
            $day->toDateString(),
            array_map(static fn (int $days): string => $easter->copy()->addDays($days)->toDateString(), [-2, 1, 39, 50]),
            true,
        );
    }

    /**
     * The wanted time on any free lift, otherwise the next free half hour.
     *
     * @return array{0: Carbon, 1: string|null}
     */
    private function freeSlot(Carbon $startsAt, int $minutes): array
    {
        $first = $this->int(0, max(0, count($this->lifts) - 1));

        for ($try = 0; $try < 40; $try++) {
            $ends = $startsAt->copy()->addMinutes($minutes);

            foreach (array_keys($this->lifts) as $step) {
                $lift = $this->lifts[($first + $step) % count($this->lifts)];

                if (! $this->isBusy($lift->id, $startsAt, $ends)) {
                    $this->occupy($lift->id, $startsAt, $ends);

                    return [$startsAt->copy()->utc(), $lift->id];
                }
            }

            $startsAt = $startsAt->copy()->addMinutes(30);
        }

        return [$startsAt->copy()->utc(), null];
    }

    private function isBusy(string $liftId, Carbon $from, Carbon $to): bool
    {
        foreach ($this->busy[$liftId] ?? [] as [$start, $end]) {
            if ($from->getTimestamp() < $end && $to->getTimestamp() > $start) {
                return true;
            }
        }

        return false;
    }

    private function occupy(string $liftId, Carbon $from, Carbon $to): void
    {
        $this->busy[$liftId][] = [$from->getTimestamp(), $to->getTimestamp()];
    }

    private function uniquePlate(string $code): string
    {
        do {
            $letters = $this->letters($this->int(1, 2));
            $plate = sprintf('%s-%s %d', $code, $letters, $this->int(1, 9999));
        } while (isset($this->plates[$plate]));

        $this->plates[$plate] = true;

        return $plate;
    }

    private function vin(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPRSTUVWXYZ0123456789';
        $vin = $prefix;

        while (strlen($vin) < 17) {
            $vin .= $alphabet[$this->int(0, strlen($alphabet) - 1)];
        }

        return substr($vin, 0, 17);
    }

    private function letters(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPRSTUVWXYZ';
        $result = '';

        for ($n = 0; $n < $length; $n++) {
            $result .= $alphabet[$this->int(0, strlen($alphabet) - 1)];
        }

        return $result;
    }

    private function asciiSlug(string $value): string
    {
        return strtolower(strtr($value, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss', ' ' => '-']));
    }

    private function randomDate(Carbon $from, Carbon $to): Carbon
    {
        if ($to->lessThanOrEqualTo($from)) {
            return $from->copy();
        }

        $date = Carbon::createFromTimestamp($this->int($from->getTimestamp(), $to->getTimestamp()), $from->getTimezone());

        if ($date->isWeekend()) {
            $date->previous(Carbon::FRIDAY);
        }

        return $date;
    }

    private function int(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    private function chance(int $percent): bool
    {
        return $this->int(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  array<array-key, T>  $values
     * @return T
     */
    private function pick(array $values): mixed
    {
        $values = array_values($values);

        return $values[$this->int(0, count($values) - 1)];
    }

    /**
     * Run a callback with the application clock set to $moment so timestamps,
     * number sequences (per year) and document dates match the history.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    private function at(Carbon $moment, Closure $callback): mixed
    {
        $previous = Carbon::getTestNow();
        Carbon::setTestNow($moment);

        try {
            return $callback();
        } finally {
            Carbon::setTestNow($previous);
        }
    }
}
