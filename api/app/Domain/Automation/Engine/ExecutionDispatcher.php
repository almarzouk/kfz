<?php

namespace App\Domain\Automation\Engine;

use App\Domain\Automation\Support\AutomationPolicyResolver;
use App\Domain\Automation\Support\ConsentGate;
use App\Domain\Automation\Support\QuietHoursGate;
use App\Domain\Automation\Support\RateCapGate;
use App\Domain\Messaging\AutomationMessageSender;
use App\Domain\Messaging\CommunicationLogger;
use App\Domain\Platform\Billing\UsageLimitService;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\InternalAutomationNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ExecutionDispatcher
{
    public function __construct(
        private readonly QuietHoursGate $quietHoursGate,
        private readonly ConsentGate $consentGate,
        private readonly RateCapGate $rateCapGate,
        private readonly CommunicationLogger $communicationLogger,
    ) {}

    public function dispatchDue(?Company $company = null, ?Carbon $asOf = null): int
    {
        $asOf ??= now();
        $dispatched = 0;

        $query = AutomationExecution::query()
            ->withoutGlobalScopes()
            ->with(['occurrence.rule'])
            ->where('status', AutomationExecution::STATUS_PLANNED)
            ->where('planned_at', '<=', $asOf)
            ->orderBy('planned_at')
            ->orderBy('id');

        if ($company !== null) {
            $query->where('company_id', $company->id);
        }

        foreach ($query->cursor() as $execution) {
            if ($this->dispatchOne($execution, $asOf)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    private function dispatchOne(AutomationExecution $execution, Carbon $asOf): bool
    {
        $occurrence = $execution->occurrence;
        $rule = $occurrence?->rule;

        if ($occurrence === null || $rule === null) {
            return false;
        }

        $company = Company::query()->find($execution->company_id);
        $customer = $this->resolveCustomer($occurrence);

        if ($customer === null && $execution->action !== 'task.create') {
            return false;
        }

        if ($customer !== null && ! $this->quietHoursGate->isDispatchAllowed($asOf, $company, $rule->channel_policy)) {
            return false;
        }

        $claimed = AutomationExecution::query()
            ->withoutGlobalScopes()
            ->whereKey($execution->id)
            ->where('status', AutomationExecution::STATUS_PLANNED)
            ->update([
                'status' => AutomationExecution::STATUS_PROCESSING,
                'attempts' => DB::raw('attempts + 1'),
            ]);

        if ($claimed === 0) {
            return false;
        }

        $execution->refresh();

        if ($execution->action !== 'task.create') {
            if ($customer === null) {
                return false;
            }

            if (! $this->consentGate->allows($customer, $execution->params)) {
                $execution->update([
                    'status' => AutomationExecution::STATUS_SKIPPED,
                    'status_reason' => $this->consentGate->skipReason($customer, $execution->params),
                    'executed_at' => $asOf,
                ]);

                return false;
            }

            if (! $this->rateCapGate->allows($customer, $rule->channel_policy, $asOf)) {
                $execution->update([
                    'status' => AutomationExecution::STATUS_SKIPPED,
                    'status_reason' => 'rate_cap',
                    'executed_at' => $asOf,
                ]);

                return false;
            }
        }

        $usageLimits = app(UsageLimitService::class);

        if ($company !== null && ! $usageLimits->allowsAutomationSend($company)) {
            $usageLimits->pauseAutomation($company);
            $execution->update([
                'status' => AutomationExecution::STATUS_SKIPPED,
                'status_reason' => 'usage_cap',
                'executed_at' => $asOf,
            ]);

            return false;
        }

        return $this->executeAction($execution, $customer, $asOf, $company);
    }

    private function executeAction(AutomationExecution $execution, ?Customer $customer, Carbon $asOf, ?Company $company = null): bool
    {
        return match ($execution->action) {
            'message.send' => $customer !== null
                ? $this->sendMessage($execution, $customer, $asOf, $company)
                : $this->markSkipped($execution, 'customer_missing', $asOf),
            'task.create' => $this->createTask($execution, $asOf),
            'notification.internal' => $this->sendInternalNotification($execution, $asOf, $company),
            default => $this->markSkipped($execution, 'unsupported_action', $asOf),
        };
    }

    private function sendMessage(AutomationExecution $execution, Customer $customer, Carbon $asOf, ?Company $company = null): bool
    {
        $params = is_array($execution->params) ? $execution->params : [];
        $channel = (string) ($params['channel'] ?? 'email');
        $template = (string) ($params['template'] ?? 'automation');
        $occurrence = $execution->occurrence;
        $rule = $occurrence?->rule;
        $channelPolicy = is_array($rule?->channel_policy) ? $rule->channel_policy : [];
        $fallback = (string) ($channelPolicy['fallback_channel']
            ?? app(AutomationPolicyResolver::class)->forCompany($company)['fallback_channel']
            ?? 'email');

        if ($this->dispatchChannel($execution, $customer, $channel, $template, $asOf, $company)) {
            return true;
        }

        if ($fallback !== $channel) {
            $fallbackParams = [...$params, 'channel' => $fallback];

            if ($this->consentGate->allows($customer, $fallbackParams)
                && $this->dispatchChannel($execution, $customer, $fallback, $template, $asOf, $company)) {
                return true;
            }
        }

        $execution->update([
            'status' => AutomationExecution::STATUS_FAILED,
            'status_reason' => 'template_missing_or_send_failed',
            'executed_at' => $asOf,
        ]);

        return false;
    }

    private function dispatchChannel(
        AutomationExecution $execution,
        Customer $customer,
        string $channel,
        string $template,
        Carbon $asOf,
        ?Company $company,
    ): bool {
        $sender = app(AutomationMessageSender::class);

        $sent = match ($channel) {
            'email' => $sender->sendEmail($execution, $customer, $template),
            'sms' => $sender->sendSms($execution, $customer, $template),
            default => false,
        };

        if (! $sent) {
            return false;
        }

        $communication = Communication::query()
            ->where('related_type', 'automation_execution')
            ->where('related_id', $execution->id)
            ->latest()
            ->first();

        $execution->update([
            'status' => AutomationExecution::STATUS_SENT,
            'executed_at' => $asOf,
            'communication_id' => $communication?->id,
        ]);

        if ($company !== null) {
            app(UsageLimitService::class)->recordAutomationSend($company);
        }

        return true;
    }

    private function createTask(AutomationExecution $execution, Carbon $asOf): bool
    {
        $execution->update([
            'status' => AutomationExecution::STATUS_SENT,
            'executed_at' => $asOf,
            'status_reason' => 'task_materialized',
        ]);

        return true;
    }

    private function sendInternalNotification(AutomationExecution $execution, Carbon $asOf, ?Company $company): bool
    {
        $params = is_array($execution->params) ? $execution->params : [];
        $title = (string) ($params['title'] ?? 'Automation');
        $body = (string) ($params['body'] ?? '');

        $users = User::query()
            ->when($company !== null, fn ($q) => $q->where('company_id', $company->id))
            ->whereNull('disabled_at')
            ->limit(20)
            ->get();

        foreach ($users as $user) {
            $user->notify(new InternalAutomationNotification($title, $body, $execution->id));
        }

        $execution->update([
            'status' => AutomationExecution::STATUS_SENT,
            'executed_at' => $asOf,
            'status_reason' => 'internal_notification',
        ]);

        return true;
    }

    private function markSkipped(AutomationExecution $execution, string $reason, Carbon $asOf): bool
    {
        $execution->update([
            'status' => AutomationExecution::STATUS_SKIPPED,
            'status_reason' => $reason,
            'executed_at' => $asOf,
        ]);

        return false;
    }

    private function resolveCustomer(AutomationOccurrence $occurrence): ?Customer
    {
        if ($occurrence->subject_type === 'vehicle') {
            $vehicle = Vehicle::query()->find($occurrence->subject_id);

            return $vehicle?->customer;
        }

        if ($occurrence->subject_type === 'customer') {
            return Customer::query()->find($occurrence->subject_id);
        }

        if ($occurrence->subject_type === 'service_record') {
            $record = ServiceRecord::query()->find($occurrence->subject_id);

            return $record?->customer;
        }

        return null;
    }
}
