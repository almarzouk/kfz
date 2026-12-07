<?php

namespace App\Domain\Messaging;

use App\Domain\Messaging\Sms\SmsGateway;
use App\Mail\CustomerServiceMail;
use App\Models\AutomationExecution;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MessageTemplate;

final class AutomationMessageSender
{
    public function __construct(
        private readonly CommunicationLogger $communicationLogger,
        private readonly TemplateRenderer $templateRenderer,
        private readonly TemplateContextFactory $templateContextFactory,
    ) {}

    public function sendEmail(
        AutomationExecution $execution,
        Customer $customer,
        string $templateKey,
    ): bool {
        $execution->loadMissing('occurrence.rule');
        $occurrence = $execution->occurrence;

        if ($occurrence === null) {
            return false;
        }

        $company = Company::query()->find($execution->company_id);
        $template = MessageTemplate::query()
            ->where('key', $templateKey)
            ->where('channel', 'email')
            ->first();

        if ($template === null) {
            return false;
        }

        $context = $this->templateContextFactory->forOccurrence($occurrence, $company);
        $rendered = $this->templateRenderer->render($template->subject, $template->body, $context);

        $communication = $this->communicationLogger->sendMailable(
            customer: $customer,
            mailable: new CustomerServiceMail($rendered['subject'], $rendered['body']),
            subject: $rendered['subject'],
            bodyPreview: mb_substr($rendered['body'], 0, 500),
            relatedType: 'automation_execution',
            relatedId: $execution->id,
            sentByType: 'automation',
        );

        return $communication->status === 'sent';
    }

    public function sendSms(
        AutomationExecution $execution,
        Customer $customer,
        string $templateKey,
    ): bool {
        $execution->loadMissing('occurrence.rule');
        $occurrence = $execution->occurrence;

        if ($occurrence === null) {
            return false;
        }

        $phone = filled($customer->mobile) ? $customer->mobile : $customer->phone;

        if (! filled($phone)) {
            return false;
        }

        $company = Company::query()->find($execution->company_id);
        $template = MessageTemplate::query()
            ->where('key', $templateKey)
            ->where('channel', 'sms')
            ->first();

        if ($template === null) {
            $template = MessageTemplate::query()
                ->where('key', $templateKey)
                ->where('channel', 'email')
                ->first();
        }

        if ($template === null) {
            return false;
        }

        $context = $this->templateContextFactory->forOccurrence($occurrence, $company);
        $rendered = $this->templateRenderer->render(null, $template->body, $context);
        $body = trim(strip_tags($rendered['body']));

        $communication = $this->communicationLogger->queueOutbound(
            customer: $customer,
            channel: 'sms',
            direction: 'outbound',
            subject: 'SMS: '.$templateKey,
            bodyPreview: mb_substr($body, 0, 500),
            relatedType: 'automation_execution',
            relatedId: $execution->id,
            sentByType: 'automation',
            sentById: $execution->id,
        );

        $gateway = app(SmsGateway::class);
        $result = $gateway->send((string) $phone, $body);

        if (! $result->success) {
            $this->communicationLogger->markFailed($communication, $result->error ?? 'SMS send failed');

            return false;
        }

        $this->communicationLogger->markSent($communication, $result->providerMessageId);

        return true;
    }
}
