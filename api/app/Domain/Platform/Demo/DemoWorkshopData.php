<?php

namespace App\Domain\Platform\Demo;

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
        'automation_executions',
        'appointments',
        'automation_occurrences',
        'communications',
        'billing_documents',
        'work_orders',
        'customers',
        'resources',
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
    ];

    private Randomizer $random;

    private Carbon $now;

    /** @var array<string, true> */
    private array $plates = [];

    /** @var array<string, int> */
    private array $odometer = [];

    /** @var list<WorkshopResource> */
    private array $lifts = [];

    private ?User $advisor = null;

    private ?User $mechanic = null;

    private ?User $office = null;

    public function __construct(
        private readonly WorkOrderNumberAllocator $workOrderNumbers,
        private readonly WorkOrderTotalsCalculator $totals,
        private readonly CreateBillingDocumentFromWorkOrder $createDocument,
        private readonly FinalizeBillingDocument $finalizeDocument,
        private readonly RecordPayment $recordPayment,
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
        $this->now = now()->copy()->startOfMinute();
        $this->plates = [];
        $this->odometer = [];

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

                $this->createUpcomingAppointments();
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
            $dates[] = $this->randomDate($since->copy()->addDays(3), $this->now->copy()->subDays(9))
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
                'created_at' => now(),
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
        $startsAt = $visit['kind'] === 'planned'
            ? $this->now->copy()->addDays($this->int(1, 12))->setTime($this->int(7, 15), $this->pick([0, 30]))
            : $visit['at']->copy();

        $status = match (true) {
            $visit['kind'] === 'planned' => $this->chance(50) ? 'bestaetigt' : 'geplant',
            $visit['status'] === WorkOrderStatus::Storniert => 'storniert',
            $visit['status'] === WorkOrderStatus::Anfrage => 'angefragt',
            default => 'erschienen',
        };

        $job = DemoCatalog::JOBS[$visit['jobs'][0]];

        Appointment::query()->create([
            'customer_id' => $visit['customer']->id,
            'vehicle_id' => $visit['vehicle']->id,
            'work_order_id' => $workOrder->id,
            'title' => $job['title'],
            'service_type' => $job['service_type'] ?? 'service',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($this->pick([60, 90, 120, 180])),
            'resource_id' => $this->liftId($this->int(0, 99)),
            'assigned_user_id' => $this->mechanic?->id,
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

    private function createUpcomingAppointments(): void
    {
        $vehicles = Vehicle::query()->orderBy('plate')->limit(40)->get();

        foreach ($vehicles as $index => $vehicle) {
            if ($index % 3 !== 0) {
                continue;
            }

            $job = $this->pick(DemoCatalog::JOBS);
            $startsAt = $this->now->copy()->addDays($this->int(0, 20))->setTime($this->int(7, 15), $this->pick([0, 30]));

            if ($startsAt->isWeekend()) {
                $startsAt->next(Carbon::MONDAY)->setTime(8, 0);
            }

            Appointment::query()->create([
                'customer_id' => $vehicle->customer_id,
                'vehicle_id' => $vehicle->id,
                'title' => $job['title'],
                'service_type' => $job['service_type'] ?? 'service',
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes(90),
                'resource_id' => $this->liftId($index),
                'assigned_user_id' => $this->mechanic?->id,
                'status' => $this->chance(55) ? 'bestaetigt' : 'geplant',
                'source' => DemoWorkshop::SOURCE,
                'notes' => $this->chance(30) ? 'Kunde wartet vor Ort.' : null,
            ]);
        }
    }

    private function liftId(int $index): ?string
    {
        if ($this->lifts === []) {
            return null;
        }

        return $this->lifts[$index % count($this->lifts)]->id;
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
