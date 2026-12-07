<?php

namespace App\Domain\Platform\Demo;

use App\Domain\Messaging\TemplateContextFactory;
use App\Domain\Messaging\TemplateRenderer;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MessageTemplate;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Renders the SMS a workshop would send — same templates, same placeholder
 * context as App\Domain\Messaging\AutomationMessageSender — without touching
 * an SMS gateway, the communication log or any other table. Read-only.
 */
final class DemoSmsPreview
{
    public const TYPE_APPOINTMENT_REMINDER = 'appointment_reminder';

    public const TYPE_VEHICLE_READY = 'vehicle_ready';

    public const TYPE_TEMPLATE = 'template';

    public const TYPES = [
        self::TYPE_APPOINTMENT_REMINDER,
        self::TYPE_VEHICLE_READY,
        self::TYPE_TEMPLATE,
    ];

    /**
     * Built-in German texts for the two staff-triggered notices. A workshop
     * template with the same key (channel sms) takes precedence.
     */
    private const DEFAULT_TEXTS = [
        self::TYPE_APPOINTMENT_REMINDER => '{{workshop.name}}: Erinnerung an Ihren Termin am {{appointment.date}} um {{appointment.time}} Uhr für {{vehicle.plate}}. Verhindert? Bitte kurz absagen unter {{workshop.phone}}.',
        self::TYPE_VEHICLE_READY => '{{workshop.name}}: Guten Tag {{customer.name}}, Ihr Fahrzeug {{vehicle.plate}} ist fertig und kann abgeholt werden. Öffnungszeiten: {{workshop.hours}}',
    ];

    public function __construct(
        private readonly TemplateRenderer $renderer,
        private readonly TemplateContextFactory $contextFactory,
    ) {}

    /**
     * @param  array{type: string, customer_id?: string|null, appointment_id?: string|null, vehicle_id?: string|null, template_key?: string|null}  $input
     * @return array{to: string, text: string, sender: string, type: string, template_key: string|null, characters: int, segments: int}
     */
    public function render(Company $company, array $input): array
    {
        $type = $input['type'];
        $appointment = null;

        if (filled($input['appointment_id'] ?? null)) {
            $appointment = Appointment::query()->findOrFail($input['appointment_id']);
        }

        $customer = $this->resolveCustomer($input, $appointment);

        if ($type === self::TYPE_APPOINTMENT_REMINDER && $appointment === null) {
            $appointment = Appointment::query()
                ->where('customer_id', $customer->id)
                ->where('starts_at', '>=', now())
                ->whereNotIn('status', ['storniert', 'no_show'])
                ->orderBy('starts_at')
                ->first();

            if ($appointment === null) {
                throw ValidationException::withMessages([
                    'type' => 'Für diesen Kunden ist kein anstehender Termin geplant.',
                ]);
            }
        }

        $vehicle = $this->resolveVehicle($input, $customer, $appointment);
        $phone = filled($customer->mobile) ? (string) $customer->mobile : (string) ($customer->phone ?? '');

        if ($phone === '') {
            throw ValidationException::withMessages([
                'customer_id' => 'Für diesen Kunden ist keine Mobilnummer hinterlegt.',
            ]);
        }

        [$templateKey, $body] = $this->templateBody($type, $input['template_key'] ?? null);

        $context = $this->contextFactory->build(
            company: $company,
            customer: $customer,
            vehicle: $vehicle,
            dueDate: $this->dueDate($vehicle),
        );

        $body = strtr($body, $this->appointmentPlaceholders($appointment));
        $text = trim(strip_tags($this->renderer->render(null, $body, $context)['body']));
        $characters = mb_strlen($text);

        return [
            'to' => self::maskPhone($phone),
            'text' => $text,
            'sender' => (string) config('sms.seven_io.sender', 'WerkstattOS'),
            'type' => $type,
            'template_key' => $templateKey,
            'characters' => $characters,
            'segments' => $characters <= 160 ? 1 : (int) ceil($characters / 153),
        ];
    }

    /** "+49 151 23456789" → "+49 151 ••••• 89". Never returns the full number. */
    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '49'.substr($digits, 1);
        }

        if (strlen($digits) < 7) {
            return '+'.str_repeat('•', max(strlen($digits), 4));
        }

        $country = substr($digits, 0, 2);
        $prefix = substr($digits, 2, 3);
        $last = substr($digits, -2);

        // Fixed-width mask so the length of the number is not revealed either.
        return '+'.$country.' '.$prefix.' ••••• '.$last;
    }

    /** @param  array<string, mixed>  $input */
    private function resolveCustomer(array $input, ?Appointment $appointment): Customer
    {
        $customerId = $input['customer_id'] ?? $appointment?->customer_id;

        if (! is_string($customerId) || $customerId === '') {
            throw ValidationException::withMessages([
                'customer_id' => 'Für diesen Termin ist kein Kunde hinterlegt.',
            ]);
        }

        return Customer::query()->whereKey($customerId)->firstOrFail();
    }

    /** @param  array<string, mixed>  $input */
    private function resolveVehicle(array $input, Customer $customer, ?Appointment $appointment): ?Vehicle
    {
        $vehicleId = $input['vehicle_id'] ?? $appointment?->vehicle_id;

        if (is_string($vehicleId) && $vehicleId !== '') {
            return Vehicle::query()->where('customer_id', $customer->id)->whereKey($vehicleId)->firstOrFail();
        }

        return Vehicle::query()
            ->where('customer_id', $customer->id)
            ->orderBy('created_at')
            ->first();
    }

    /** @return array{0: string|null, 1: string} */
    private function templateBody(string $type, ?string $templateKey): array
    {
        if ($type === self::TYPE_TEMPLATE) {
            $template = $this->findTemplate((string) $templateKey);

            if ($template === null) {
                throw ValidationException::withMessages([
                    'template_key' => 'Diese Vorlage gibt es nicht.',
                ]);
            }

            return [$template->key, $template->body];
        }

        $override = MessageTemplate::query()->where('key', $type)->where('channel', 'sms')->first();

        return [$override?->key, $override->body ?? self::DEFAULT_TEXTS[$type]];
    }

    private function findTemplate(string $key): ?MessageTemplate
    {
        if ($key === '') {
            return null;
        }

        return MessageTemplate::query()->where('key', $key)->where('channel', 'sms')->first()
            ?? MessageTemplate::query()->where('key', $key)->where('channel', 'email')->first();
    }

    private function dueDate(?Vehicle $vehicle): string
    {
        $date = $vehicle?->next_hu_at;

        if ($date instanceof Carbon && $date->isFuture()) {
            return $date->format('d.m.Y');
        }

        return now()->addDays(7)->format('d.m.Y');
    }

    /** @return array<string, string> */
    private function appointmentPlaceholders(?Appointment $appointment): array
    {
        if ($appointment === null) {
            return ['{{appointment.date}}' => '', '{{appointment.time}}' => ''];
        }

        $startsAt = $appointment->starts_at->copy()->timezone('Europe/Berlin');

        return [
            '{{appointment.date}}' => $startsAt->format('d.m.Y'),
            '{{appointment.time}}' => $startsAt->format('H:i'),
        ];
    }
}
