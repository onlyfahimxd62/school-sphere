<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the global permission catalog. With spatie/permission "teams"
 * mode enabled, permissions themselves are global (team_id = NULL); only
 * role assignments and the `model_has_roles`/`model_has_permissions`
 * pivots are tenant-scoped via the team key.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        /** @var PermissionContract $permissionModel */
        $permissionModel = App::make(PermissionRegistrar::class)->getPermissionClass();

        $catalog = config('permissions');
        $count = 0;

        foreach ($catalog as $domain => $entries) {
            foreach ($entries as $name) {
                $permissionModel::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]);
                $count++;
            }
        }

        App::make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command->info("Seeded {$count} permissions.");
    }
}
