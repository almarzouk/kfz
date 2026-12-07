<?php

namespace App\Domain\Messaging\Sms;

use Illuminate\Support\Facades\Http;

final class SevenIoSmsGateway implements SmsGateway
{
    public function send(string $to, string $body): SmsSendResult
    {
        $apiKey = (string) config('sms.seven_io.api_key');

        if ($apiKey === '') {
            return new SmsSendResult(false, error: 'SEVEN_IO_API_KEY is not configured.');
        }

        $response = Http::withHeaders([
            'X-Api-Key' => $apiKey,
            'Accept' => 'application/json',
        ])->asForm()->post('https://gateway.seven.io/api/sms', [
            'to' => $to,
            'text' => $body,
            'from' => config('sms.seven_io.sender'),
        ]);

        if (! $response->successful()) {
            return new SmsSendResult(
                false,
                error: $response->json('error') ?? $response->body(),
            );
        }

        $messageId = $response->json('messages.0.id')
            ?? $response->json('id')
            ?? null;

        return new SmsSendResult(true, is_string($messageId) ? $messageId : null);
    }
}
