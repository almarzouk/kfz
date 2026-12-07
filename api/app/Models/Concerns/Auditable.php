<?php

namespace App\Models\Concerns;

use App\Support\Audit\AuditDiff;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/** @phpstan-require-extends Model */
trait Auditable
{
    /** @return list<string> */
    public function auditMaskedAttributes(): array
    {
        return [];
    }

    protected static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            if (method_exists($model, 'recordAuditEntry')) {
                $model->recordAuditEntry('created');
            }
        });

        static::updated(function (Model $model): void {
            if (method_exists($model, 'recordAuditEntry')) {
                $model->recordAuditEntry('updated');
            }
        });

        static::deleted(function (Model $model): void {
            if (method_exists($model, 'recordAuditEntry')) {
                $model->recordAuditEntry('deleted');
            }
        });
    }

    protected function recordAuditEntry(string $action): void
    {
        $changes = AuditDiff::fromModelChange($this, $action, $this->auditMaskedAttributes());

        if ($action === 'updated' && $changes === null) {
            return;
        }

        app(AuditLogger::class)->log($action, $this, $changes);
    }
}
