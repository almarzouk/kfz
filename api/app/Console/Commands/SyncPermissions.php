<?php

namespace App\Console\Commands;

use App\Support\Authorization\PermissionRegistry;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissions extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Sync permission registry into the database (idempotent; reports orphans)';

    public function handle(PermissionRegistrar $registrar): int
    {
        $registryNames = PermissionRegistry::names();
        $created = 0;
        $existing = 0;

        foreach (PermissionRegistry::definitions() as $name => $definition) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $name, 'guard_name' => $definition['guard']],
            );

            if ($permission->wasRecentlyCreated) {
                $created++;
            } else {
                $existing++;
            }
        }

        $orphans = Permission::query()
            ->where('guard_name', PermissionRegistry::GUARD_WEB)
            ->whereNotIn('name', $registryNames)
            ->pluck('name')
            ->all();

        $registrar->forgetCachedPermissions();

        $this->info("Permissions synced: {$created} created, {$existing} unchanged.");

        if ($orphans !== []) {
            $this->warn('Orphan permissions (in DB, not in registry): '.implode(', ', $orphans));
        } else {
            $this->info('No orphan permissions found.');
        }

        return self::SUCCESS;
    }
}
