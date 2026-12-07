<?php

namespace App\Domain\Messaging\Sms;

final readonly class SmsSendResult
{
    public function __construct(
        public bool $success,
        public ?string $providerMessageId = null,
        public ?string $error = null,
    ) {}
}
