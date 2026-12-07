<?php

namespace App\Domain\Messaging\Sms;

use Illuminate\Support\Str;

final class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{to: string, body: string, id: string}> */
    public static array $sent = [];

    public function send(string $to, string $body): SmsSendResult
    {
        $id = 'fake-sms-'.Str::uuid7();

        self::$sent[] = [
            'to' => $to,
            'body' => $body,
            'id' => $id,
        ];

        return new SmsSendResult(true, $id);
    }

    public static function reset(): void
    {
        self::$sent = [];
    }
}
