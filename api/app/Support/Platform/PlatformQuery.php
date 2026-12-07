<?php

namespace App\Support\Platform;

use App\Models\PlatformAdmin;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The only path for platform-admin cross-tenant access.
 *
 * The API runs as a NOBYPASSRLS role, so tenant tables are invisible without
 * a tenant context. Platform admins legitimately need cross-tenant reads, so
 * this helper opens the explicit RLS bypass window (CurrentTenant::withoutRls)
 * for exactly one callback, and only for an authenticated platform admin.
 *
 * - read():   cross-tenant, read-only callback.
 * - mutate(): cross-tenant change in a transaction, always followed by an
 *             audit_logs entry (action, subject, before/after, workshop).
 */
final class PlatformQuery
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function read(callable $callback): mixed
    {
        $this->admin();

        return CurrentTenant::withoutRls($callback);
    }

    /**
     * Runs $callback (which returns the audit `changes` payload) and records
     * the audit entry in the same transaction.
     *
     * @param  callable(): array{before: array<string, mixed>, after: array<string, mixed>}  $callback
     */
    public function mutate(string $action, Model $subject, ?string $companyId, callable $callback): void
    {
        $this->admin();

        CurrentTenant::withoutRls(function () use ($action, $subject, $companyId, $callback): void {
            DB::transaction(function () use ($action, $subject, $companyId, $callback): void {
                $changes = $callback();

                $this->audit->log($action, $subject, $changes, $companyId);
            });
        });
    }

    public function admin(): PlatformAdmin
    {
        $admin = Auth::guard('platform')->user();

        if (! $admin instanceof PlatformAdmin) {
            throw new AuthenticationException('Platform admin required.', ['platform']);
        }

        return $admin;
    }
}
