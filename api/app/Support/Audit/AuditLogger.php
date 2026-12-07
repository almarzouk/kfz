<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class AuditLogger
{
    public function __construct(
        private AuditContext $context,
        private AuditPartitionManager $partitionManager,
    ) {}

    /**
     * @param  array{before: array<string, mixed>, after: array<string, mixed>}|null  $changes
     */
    public function log(
        string $action,
        ?Model $subject = null,
        ?array $changes = null,
        ?string $companyId = null,
    ): AuditLog {
        $companyId ??= $this->resolveCompanyId($subject);
        $loggedAt = now();

        $this->partitionManager->ensurePartitionFor($loggedAt);

        return AuditLog::query()->create([
            'id' => (string) Str::uuid7(),
            'company_id' => $companyId,
            'actor_type' => $this->context->actorType(),
            'actor_id' => $this->context->actorId(),
            'impersonator_id' => $this->context->impersonatorId(),
            'action' => $action,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject !== null ? $subject->getKey() : null,
            'changes' => $changes,
            'ip' => $this->context->ip(),
            'user_agent' => $this->context->userAgent(),
            'created_at' => $loggedAt,
        ]);
    }

    private function resolveCompanyId(?Model $subject): ?string
    {
        if ($subject !== null && $subject->getAttribute('company_id') !== null) {
            return (string) $subject->getAttribute('company_id');
        }

        return null;
    }
}
