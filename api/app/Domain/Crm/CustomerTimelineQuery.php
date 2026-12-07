<?php

namespace App\Domain\Crm;

use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Customer;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class CustomerTimelineQuery
{
    /**
     * @return Collection<int, array{
     *     id: string,
     *     type: string,
     *     occurred_at: string,
     *     title: string,
     *     summary: string|null,
     *     meta: array<string, mixed>
     * }>
     */
    public function forCustomer(Customer $customer, int $limit = 50): Collection
    {
        /** @var Collection<int, array{id: string, type: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}> $items */
        $items = collect();

        foreach (Communication::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get() as $communication) {
            $items->push($this->communicationItem($communication));
        }

        foreach (AuditLog::query()
            ->where('subject_type', Customer::class)
            ->where('subject_id', $customer->id)
            ->whereIn('action', ['created', 'updated', 'consent_changed'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get() as $log) {
            $items->push($this->auditItem($log));
        }

        if (filled($customer->notes)) {
            $items->push($this->noteItem($customer));
        }

        return $items
            ->sortByDesc('occurred_at')
            ->values()
            ->take($limit)
            ->values();
    }

    /**
     * @return array{id: string, type: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function communicationItem(Communication $communication): array
    {
        return [
            'id' => 'communication:'.$communication->id,
            'type' => 'communication',
            'occurred_at' => $this->isoTimestamp($communication->created_at),
            'title' => $this->communicationTitle($communication),
            'summary' => $communication->body_preview,
            'meta' => [
                'channel' => $communication->channel,
                'direction' => $communication->direction,
                'status' => $communication->status,
                'subject' => $communication->subject,
                'sent_by_type' => $communication->sent_by_type,
            ],
        ];
    }

    /**
     * @return array{id: string, type: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function auditItem(AuditLog $log): array
    {
        return [
            'id' => 'audit:'.$log->id,
            'type' => 'audit',
            'occurred_at' => $this->isoTimestamp($log->created_at),
            'title' => $this->auditTitle($log),
            'summary' => $this->auditSummary($log),
            'meta' => [
                'action' => $log->action,
                'changes' => $log->changes,
            ],
        ];
    }

    /**
     * @return array{id: string, type: string, occurred_at: string, title: string, summary: string|null, meta: array<string, mixed>}
     */
    private function noteItem(Customer $customer): array
    {
        return [
            'id' => 'note:'.$customer->id,
            'type' => 'note',
            'occurred_at' => $this->isoTimestamp($customer->updated_at ?? $customer->created_at),
            'title' => 'Kundennotiz',
            'summary' => $customer->notes,
            'meta' => [],
        ];
    }

    private function isoTimestamp(?DateTimeInterface $value): string
    {
        if ($value instanceof Carbon) {
            return $value->toIso8601String();
        }

        return now()->toIso8601String();
    }

    private function communicationTitle(Communication $communication): string
    {
        $channel = match ($communication->channel) {
            'email' => 'E-Mail',
            'sms' => 'SMS',
            'whatsapp' => 'WhatsApp',
            'phone' => 'Telefon',
            'letter' => 'Brief',
            'portal' => 'Portal',
            default => ucfirst($communication->channel),
        };

        $direction = $communication->direction === 'inbound' ? 'Eingehend' : 'Ausgehend';

        return trim("{$direction} · {$channel}".($communication->subject ? " · {$communication->subject}" : ''));
    }

    private function auditTitle(AuditLog $log): string
    {
        return match ($log->action) {
            'created' => 'Kunde angelegt',
            'consent_changed' => 'Einwilligung geändert',
            default => 'Kundendaten aktualisiert',
        };
    }

    private function auditSummary(AuditLog $log): ?string
    {
        if ($log->action === 'consent_changed') {
            $channel = $log->changes['after']['channel'] ?? 'unbekannt';
            $granted = ($log->changes['after']['granted'] ?? false) ? 'erteilt' : 'widerrufen';

            return "Kanal {$channel}: {$granted}";
        }

        if ($log->action === 'updated' && isset($log->changes['after']['notes'])) {
            return 'Notiz aktualisiert';
        }

        return null;
    }
}
