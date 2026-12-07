<?php

namespace App\Domain\Messaging;

use App\Domain\Crm\Events\CommunicationLogged;
use App\Models\Communication;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class CommunicationLogger
{
    public function queueOutbound(
        Customer $customer,
        string $channel,
        string $direction,
        ?string $subject = null,
        ?string $bodyPreview = null,
        string $sentByType = 'user',
        ?string $sentById = null,
        ?string $relatedType = null,
        ?string $relatedId = null,
    ): Communication {
        $communication = Communication::query()->create([
            'customer_id' => $customer->id,
            'channel' => $channel,
            'direction' => $direction,
            'subject' => $subject,
            'body_preview' => $bodyPreview,
            'status' => 'queued',
            'sent_by_type' => $sentByType,
            'sent_by_id' => $sentById,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
        ]);

        CommunicationLogged::dispatch($customer, $communication);

        return $communication;
    }

    public function markSent(Communication $communication, ?string $providerMessageId = null): Communication
    {
        $communication->update([
            'status' => 'sent',
            'provider_message_id' => $providerMessageId,
            'error' => null,
        ]);

        return $communication->fresh() ?? $communication;
    }

    public function markDelivered(Communication $communication, string $deliveryStatus = 'delivered'): Communication
    {
        $communication->update([
            'delivery_status' => $deliveryStatus,
            'delivered_at' => now(),
        ]);

        return $communication->fresh() ?? $communication;
    }

    public function markFailed(Communication $communication, string $error): Communication
    {
        $communication->update([
            'status' => 'failed',
            'error' => $error,
        ]);

        return $communication->fresh() ?? $communication;
    }

    public function sendMailable(
        Customer $customer,
        Mailable $mailable,
        ?User $sender = null,
        ?string $subject = null,
        ?string $bodyPreview = null,
        ?string $relatedType = null,
        ?string $relatedId = null,
        ?string $sentByType = null,
    ): Communication {
        $subject ??= $this->resolveSubject($mailable);
        $bodyPreview ??= $subject;

        $communication = $this->queueOutbound(
            customer: $customer,
            channel: 'email',
            direction: 'outbound',
            subject: $subject,
            bodyPreview: $bodyPreview,
            sentByType: $sentByType ?? ($sender !== null ? 'user' : 'system'),
            sentById: $sender?->id,
            relatedType: $relatedType,
            relatedId: $relatedId,
        );

        if (! filled($customer->email)) {
            return $this->markFailed($communication, 'Customer has no email address.');
        }

        try {
            Mail::to($customer->email)->send($mailable);

            return $this->markSent($communication, 'local-'.Str::uuid7());
        } catch (Throwable $exception) {
            return $this->markFailed($communication, $exception->getMessage());
        }
    }

    private function resolveSubject(Mailable $mailable): string
    {
        if (method_exists($mailable, 'envelope')) {
            $envelope = $mailable->envelope();

            if (filled($envelope->subject)) {
                return (string) $envelope->subject;
            }
        }

        return 'Nachricht';
    }
}
