<?php

namespace Database\Seeders;

use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\TenantCounter;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\WorkOrder;
use App\Models\WorkOrderComment;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderTask;
use App\Models\WorkshopResource;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Rich demo timeline data for customer detail + vehicle detail pages.
 */
final class DevTimelineSeeder extends Seeder
{
    public function run(): void
    {
        $company = $this->resolveDemoCompany();

        if ($company === null) {
            return;
        }

        $skipMainTimeline = WorkOrder::query()
            ->where('company_id', $company->id)
            ->where('number', 'A-2026-00001')
            ->exists();

        $demoUser = User::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('email', 'demo@zunfta.de')
            ->first();

        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            if (! $skipMainTimeline) {
                $this->seedCustomerTimelines($company, $demoUser);
                $this->seedVehicleTimelines($company, $demoUser);
                $this->syncWorkOrderCounter($company);
            }

            $this->seedWorkOrderItems($company);
            $this->seedWorkOrderCollaboration($company, $demoUser);
            $this->seedScheduling($company);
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

    private function seedCustomerTimelines(Company $company, ?User $actor): void
    {
        $scenarios = [
            'anna.meyer@example.com' => [
                'notes' => 'Stammkundin seit 2019. Bevorzugt Termine vormittags.',
                'communications' => [
                    [
                        'channel' => 'email',
                        'direction' => 'outbound',
                        'subject' => 'Kostenvoranschlag A-2026-00001',
                        'body_preview' => 'Ihr KVA für Bremsen + Ölwechsel liegt zur Freigabe bereit.',
                        'status' => 'sent',
                        'days_ago' => 2,
                    ],
                    [
                        'channel' => 'phone',
                        'direction' => 'inbound',
                        'subject' => 'Rückruf Terminabstimmung',
                        'body_preview' => 'Kunde fragte nach früherem Abholtermin.',
                        'status' => 'sent',
                        'days_ago' => 5,
                    ],
                ],
            ],
            'max.schmidt@example.com' => [
                'notes' => 'Hat Firmenwagen-Priorität. Rechnung per E-Mail.',
                'communications' => [
                    [
                        'channel' => 'email',
                        'direction' => 'outbound',
                        'subject' => 'Diagnose-Update',
                        'body_preview' => 'Wir haben einen Defekt an der Abgasanlage festgestellt.',
                        'status' => 'sent',
                        'days_ago' => 1,
                    ],
                ],
            ],
            's.keller@emsland-logistik.example' => [
                'notes' => 'Flottenkunde — 3 Fahrzeuge geplant für Q3.',
                'communications' => [
                    [
                        'channel' => 'email',
                        'direction' => 'outbound',
                        'subject' => 'Fahrzeug fertig zur Abholung',
                        'body_preview' => 'Ihr Sprinter EL-KA 300 kann abgeholt werden.',
                        'status' => 'sent',
                        'days_ago' => 0,
                    ],
                    [
                        'channel' => 'sms',
                        'direction' => 'outbound',
                        'subject' => null,
                        'body_preview' => 'Ihr Fahrzeug ist fertig. Abholung ab 16:00 möglich.',
                        'status' => 'sent',
                        'days_ago' => 0,
                    ],
                ],
            ],
            'erika@example.com' => [
                'notes' => 'Neukundin — HU-Termin anfragen.',
                'communications' => [
                    [
                        'channel' => 'email',
                        'direction' => 'outbound',
                        'subject' => 'Willkommen in der Werkstatt',
                        'body_preview' => 'Vielen Dank für Ihre Anfrage. Wir melden uns mit einem Termin.',
                        'status' => 'sent',
                        'days_ago' => 3,
                    ],
                ],
            ],
            'thomas.weber@example.com' => [
                'notes' => 'Regelmäßiger Inspektionskunde.',
                'communications' => [
                    [
                        'channel' => 'email',
                        'direction' => 'outbound',
                        'subject' => 'Rechnung A-2026-00005',
                        'body_preview' => 'Vielen Dank für Ihren Besuch. Rechnung im Anhang.',
                        'status' => 'sent',
                        'days_ago' => 14,
                    ],
                ],
            ],
            'julia.brandt@example.com' => [
                'notes' => 'Interessiert an Sommercheck — noch kein Fahrzeug hinterlegt.',
                'communications' => [
                    [
                        'channel' => 'phone',
                        'direction' => 'inbound',
                        'subject' => 'Erstberatung',
                        'body_preview' => 'Anfrage zu Inspektionspaket und HU.',
                        'status' => 'sent',
                        'days_ago' => 7,
                    ],
                ],
            ],
        ];

        foreach ($scenarios as $email => $scenario) {
            $customer = Customer::query()->where('company_id', $company->id)->where('email', $email)->first();

            if ($customer === null) {
                continue;
            }

            if (filled($scenario['notes']) && blank($customer->notes)) {
                $customer->update(['notes' => $scenario['notes']]);
            }

            foreach ($scenario['communications'] as $communication) {
                Communication::query()->create([
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                    'channel' => $communication['channel'],
                    'direction' => $communication['direction'],
                    'subject' => $communication['subject'],
                    'body_preview' => $communication['body_preview'],
                    'status' => $communication['status'],
                    'sent_by_type' => $actor ? User::class : 'system',
                    'sent_by_id' => $actor?->id,
                    'created_at' => now()->subDays($communication['days_ago']),
                    'updated_at' => now()->subDays($communication['days_ago']),
                ]);
            }

            if (! AuditLog::query()
                ->where('subject_id', $customer->id)
                ->where('action', 'created')
                ->exists()) {
                AuditLog::query()->create([
                    'company_id' => $company->id,
                    'actor_type' => $actor ? User::class : null,
                    'actor_id' => $actor?->id,
                    'action' => 'created',
                    'subject_type' => Customer::class,
                    'subject_id' => $customer->id,
                    'changes' => [
                        'after' => [
                            'display_name' => $customer->display_name,
                            'email' => $customer->email,
                        ],
                    ],
                    'created_at' => now()->subMonths(2),
                ]);
            }
        }
    }

    private function seedVehicleTimelines(Company $company, ?User $actor): void
    {
        $vehicles = [
            'EL-KA 100' => [
                'next_hu_at' => now()->addDays(45)->toDateString(),
                'mileage' => [
                    ['km' => 140800, 'days_ago' => 90, 'source' => MileageLog::SOURCE_RECEPTION],
                    ['km' => 142100, 'days_ago' => 30, 'source' => MileageLog::SOURCE_MANUAL],
                    ['km' => 143210, 'days_ago' => 3, 'source' => MileageLog::SOURCE_MANUAL],
                ],
                'work_order' => ['number' => 'A-2026-00001', 'status' => 'in_arbeit', 'days_ago' => 4],
                'documents' => [
                    ['title' => 'Fahrzeugschein', 'category' => VehicleDocument::CATEGORY_FAHRZEUGSCHEIN, 'filename' => 'schein-golf.pdf'],
                    ['title' => 'HU Bericht 2025', 'category' => VehicleDocument::CATEGORY_HU_BERICHT, 'filename' => 'hu-2025.pdf'],
                ],
            ],
            'EL-KA 200' => [
                'next_hu_at' => now()->addMonths(8)->toDateString(),
                'mileage' => [
                    ['km' => 87500, 'days_ago' => 60, 'source' => MileageLog::SOURCE_RECEPTION],
                    ['km' => 89200, 'days_ago' => 2, 'source' => MileageLog::SOURCE_MANUAL],
                ],
                'work_order' => ['number' => 'A-2026-00002', 'status' => 'diagnose', 'days_ago' => 1],
                'documents' => [
                    ['title' => 'Schadensfoto Abgasanlage', 'category' => VehicleDocument::CATEGORY_OTHER, 'filename' => 'schaden.jpg'],
                ],
            ],
            'EL-KA 300' => [
                'next_hu_at' => now()->addDays(120)->toDateString(),
                'mileage' => [
                    ['km' => 218900, 'days_ago' => 45, 'source' => MileageLog::SOURCE_RECEPTION],
                    ['km' => 221400, 'days_ago' => 1, 'source' => MileageLog::SOURCE_MANUAL],
                ],
                'work_order' => ['number' => 'A-2026-00003', 'status' => 'fertig_zur_abholung', 'days_ago' => 3],
                'documents' => [
                    ['title' => 'Serviceprotokoll', 'category' => VehicleDocument::CATEGORY_OTHER, 'filename' => 'service.pdf'],
                ],
            ],
            'EL-KA 400' => [
                'next_hu_at' => now()->addDays(14)->toDateString(),
                'mileage' => [
                    ['km' => 45600, 'days_ago' => 7, 'source' => MileageLog::SOURCE_MANUAL],
                ],
                'work_order' => ['number' => 'A-2026-00004', 'status' => 'anfrage', 'days_ago' => 0],
                'documents' => [],
            ],
            'EL-KA 500' => [
                'next_hu_at' => now()->subDays(20)->toDateString(),
                'mileage' => [
                    ['km' => 65000, 'days_ago' => 120, 'source' => MileageLog::SOURCE_RECEPTION],
                    ['km' => 66500, 'days_ago' => 30, 'source' => MileageLog::SOURCE_INVOICE],
                    ['km' => 67800, 'days_ago' => 14, 'source' => MileageLog::SOURCE_MANUAL],
                ],
                'work_order' => ['number' => 'A-2026-00005', 'status' => 'abgeschlossen', 'days_ago' => 14],
                'documents' => [
                    ['title' => 'Rechnungsbeleg', 'category' => VehicleDocument::CATEGORY_OTHER, 'filename' => 'rechnung.pdf'],
                    ['title' => 'HU Bericht', 'category' => VehicleDocument::CATEGORY_HU_BERICHT, 'filename' => 'hu-bericht.pdf'],
                ],
            ],
        ];

        foreach ($vehicles as $plate => $scenario) {
            $vehicle = Vehicle::query()
                ->where('company_id', $company->id)
                ->where('plate', $plate)
                ->first();

            if ($vehicle === null) {
                continue;
            }

            $vehicle->update([
                'next_hu_at' => $scenario['next_hu_at'],
            ]);

            foreach ($scenario['mileage'] as $log) {
                if (MileageLog::query()->where('vehicle_id', $vehicle->id)->where('km', $log['km'])->exists()) {
                    continue;
                }

                MileageLog::query()->create([
                    'vehicle_id' => $vehicle->id,
                    'km' => $log['km'],
                    'recorded_at' => now()->subDays($log['days_ago']),
                    'source' => $log['source'],
                    'recorded_by' => $actor?->id,
                ]);
            }

            $orderData = $scenario['work_order'];
            WorkOrder::query()->create([
                'company_id' => $company->id,
                'customer_id' => $vehicle->customer_id,
                'vehicle_id' => $vehicle->id,
                'number' => $orderData['number'],
                'status' => $orderData['status'],
                'priority' => 'normal',
                'source' => 'manual',
                'created_by' => $actor?->id,
                'created_at' => now()->subDays($orderData['days_ago']),
                'updated_at' => now()->subDays($orderData['days_ago']),
            ]);

            foreach ($scenario['documents'] as $document) {
                $this->seedDocument($company, $vehicle, $document, $actor);
            }
        }
    }

    /**
     * @param  array{title: string, category: string, filename: string}  $document
     */
    private function seedDocument(Company $company, Vehicle $vehicle, array $document, ?User $actor): void
    {
        $documentId = (string) Str::uuid7();
        $path = sprintf(
            '%s/vehicles/%s/%s/%s',
            $company->id,
            $vehicle->id,
            $documentId,
            $document['filename'],
        );

        $content = str_contains($document['filename'], '.pdf')
            ? '%PDF-1.4 demo'
            : 'demo-image-content';

        Storage::disk('documents')->put($path, $content);

        VehicleDocument::query()->create([
            'id' => $documentId,
            'vehicle_id' => $vehicle->id,
            'title' => $document['title'],
            'category' => $document['category'],
            'disk' => 'documents',
            'path' => $path,
            'original_filename' => $document['filename'],
            'mime_type' => str_ends_with($document['filename'], '.pdf') ? 'application/pdf' : 'image/jpeg',
            'size_bytes' => strlen($content),
            'uploaded_by' => $actor?->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);
    }

    private function syncWorkOrderCounter(Company $company): void
    {
        $year = (string) now()->year;
        $counterKey = "work_order_{$year}";

        TenantCounter::query()->updateOrCreate(
            [
                'company_id' => $company->id,
                'counter_key' => $counterKey,
            ],
            [
                'value' => 5,
            ],
        );
    }

    private function seedWorkOrderItems(Company $company): void
    {
        $calculator = app(WorkOrderTotalsCalculator::class);
        $catalog = [
            'A-2026-00001' => [
                ['type' => WorkOrderItem::TYPE_LABOR, 'title' => 'Bremsbeläge vorne', 'qty' => 1.2, 'unit' => 'Std', 'unit_price_cents' => 9500, 'vat_rate' => 19, 'approval_status' => WorkOrderItem::APPROVAL_APPROVED],
                ['type' => WorkOrderItem::TYPE_PART, 'title' => 'Bremsbelag-Satz', 'qty' => 1, 'unit' => 'Satz', 'unit_price_cents' => 8900, 'vat_rate' => 19, 'approval_status' => WorkOrderItem::APPROVAL_APPROVED],
                ['type' => WorkOrderItem::TYPE_LABOR, 'title' => 'Ölwechsel', 'qty' => 0.5, 'unit' => 'Std', 'unit_price_cents' => 9500, 'vat_rate' => 19],
            ],
            'A-2026-00002' => [
                ['type' => WorkOrderItem::TYPE_LABOR, 'title' => 'Diagnose Abgasanlage', 'qty' => 1, 'unit' => 'Std', 'unit_price_cents' => 9800, 'vat_rate' => 19],
                ['type' => WorkOrderItem::TYPE_TEXT, 'title' => 'Hinweis', 'qty' => 1, 'unit' => 'Stk', 'unit_price_cents' => 0, 'vat_rate' => 19],
            ],
            'A-2026-00003' => [
                ['type' => WorkOrderItem::TYPE_LABOR, 'title' => 'Inspektion groß', 'qty' => 2, 'unit' => 'Std', 'unit_price_cents' => 9200, 'vat_rate' => 19, 'approval_status' => WorkOrderItem::APPROVAL_APPROVED],
            ],
            'A-2026-00005' => [
                ['type' => WorkOrderItem::TYPE_LABOR, 'title' => 'Inspektion + HU', 'qty' => 1.5, 'unit' => 'Std', 'unit_price_cents' => 9500, 'vat_rate' => 19, 'approval_status' => WorkOrderItem::APPROVAL_APPROVED],
                ['type' => WorkOrderItem::TYPE_PART, 'title' => 'Ölfilter', 'qty' => 1, 'unit' => 'Stk', 'unit_price_cents' => 1890, 'vat_rate' => 19],
            ],
        ];

        foreach ($catalog as $number => $items) {
            $workOrder = WorkOrder::query()->where('company_id', $company->id)->where('number', $number)->first();

            if ($workOrder === null) {
                continue;
            }

            if ($workOrder->items()->where('type', '!=', WorkOrderItem::TYPE_TEXT)->exists()) {
                continue;
            }

            $createdItems = [];

            foreach ($items as $index => $item) {
                $createdItems[] = WorkOrderItem::query()->create([
                    'work_order_id' => $workOrder->id,
                    'position' => $index + 1,
                    'type' => $item['type'],
                    'title' => $item['title'],
                    'qty' => $item['qty'],
                    'unit' => $item['unit'],
                    'unit_price_cents' => $item['unit_price_cents'],
                    'vat_rate' => $item['vat_rate'],
                    'approval_status' => $item['approval_status'] ?? WorkOrderItem::APPROVAL_NOT_REQUIRED,
                    'approved_at' => ($item['approval_status'] ?? null) === WorkOrderItem::APPROVAL_APPROVED ? now()->subDays(2) : null,
                ]);
            }

            $workOrder->update(['totals' => $calculator->calculate($createdItems)]);
        }
    }

    private function seedWorkOrderCollaboration(Company $company, ?User $actor): void
    {
        if (WorkOrderComment::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $order = WorkOrder::query()
            ->where('company_id', $company->id)
            ->where('number', 'A-2026-00001')
            ->first();

        if ($order === null) {
            return;
        }

        WorkOrderComment::query()->create([
            'work_order_id' => $order->id,
            'body' => 'Kunde möchte vor Zusatzarbeiten angerufen werden.',
            'author_id' => $actor?->id,
            'created_at' => now()->subDays(2),
        ]);

        WorkOrderTask::query()->create([
            'work_order_id' => $order->id,
            'title' => 'Probefahrt nach Bremsenservice',
            'source' => WorkOrderTask::SOURCE_MANUAL,
            'done_at' => now()->subDay(),
            'done_by' => $actor?->id,
            'created_at' => now()->subDays(2),
        ]);

        $mediaId = (string) Str::uuid7();
        $path = sprintf('%s/work-orders/%s/%s/finding.jpg', $company->id, $order->id, $mediaId);
        Storage::disk('documents')->put($path, base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAn/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA//2Q==',
        ));

        WorkOrderMedia::query()->create([
            'id' => $mediaId,
            'work_order_id' => $order->id,
            'kind' => WorkOrderMedia::KIND_FINDING,
            'caption' => 'Bremsbelag verschlissen',
            'disk' => 'documents',
            'path' => $path,
            'original_filename' => 'finding.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 200,
            'share_with_customer' => true,
            'taken_by' => $actor?->id,
            'created_at' => now()->subDays(3),
        ]);
    }

    private function seedScheduling(Company $company): void
    {
        if (WorkshopResource::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $liftOne = WorkshopResource::query()->create([
            'name' => 'Hebebühne 1',
            'kind' => 'lift',
            'sort' => 0,
        ]);

        $liftTwo = WorkshopResource::query()->create([
            'name' => 'Hebebühne 2',
            'kind' => 'lift',
            'sort' => 1,
        ]);

        $order = WorkOrder::query()
            ->where('company_id', $company->id)
            ->where('number', 'A-2026-00001')
            ->first();

        if ($order === null) {
            return;
        }

        $startsAt = now()->addDay()->setTime(10, 0);
        $endsAt = $startsAt->copy()->addHours(2);

        Appointment::query()->create([
            'customer_id' => $order->customer_id,
            'vehicle_id' => $order->vehicle_id,
            'work_order_id' => $order->id,
            'title' => 'HU / AU',
            'service_type' => 'inspection',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'resource_id' => $liftOne->id,
            'status' => 'bestaetigt',
            'source' => 'manual',
        ]);

        Appointment::query()->create([
            'customer_id' => $order->customer_id,
            'vehicle_id' => $order->vehicle_id,
            'title' => 'Ölwechsel',
            'service_type' => 'service',
            'starts_at' => $startsAt->copy()->addHours(3),
            'ends_at' => $startsAt->copy()->addHours(4),
            'resource_id' => $liftTwo->id,
            'status' => 'geplant',
            'source' => 'manual',
        ]);
    }
}
