<?php

namespace App\Domain\Messaging\Sms;

interface SmsGateway
{
    public function send(string $to, string $body): SmsSendResult;
}
