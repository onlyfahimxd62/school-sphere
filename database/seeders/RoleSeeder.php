<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeds canonical roles. SaaS roles are created with team_id = NULL so
 * they apply on the central super-admin surface. Tenant roles are seeded
 * once per tenant with the tenant's id as the team key.
 *
 * Wildcard expansion: a permission entry like "students.*" is replaced
 * by every permission whose name starts with "students.".
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = App::make(PermissionRegistrar::class);
        $allPermissions = Permission::query()->pluck('name')->all();

        $registrar->setPermissionsTeamId(null);

        foreach (config('roles.saas') as $name => $patterns) {
            /** @var Role $role */
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
                'team_id' => null,
            ]);

            $role->syncPermissions($this->expand($patterns, $allPermissions));
        }

        Tenant::query()->each(function (Tenant $tenant) use ($registrar, $allPermissions): void {
            $registrar->setPermissionsTeamId($tenant->id);

            foreach (config('roles.tenant') as $name => $patterns) {
                /** @var Role $role */
                $role = Role::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                    'team_id' => $tenant->id,
                ]);

                $role->syncPermissions($this->expand($patterns, $allPermissions));
            }
        });

        $registrar->forgetCachedPermissions();

        $this->command->info('Roles seeded for SaaS and all existing tenants.');
    }

    /**
     * @param  array<int, string>  $patterns
     * @param  array<int, string>  $allPermissions
     * @return array<int, string>
     */
    private function expand(array $patterns, array $allPermissions): array
    {
        $resolved = [];

        foreach ($patterns as $pattern) {
            if ($pattern === '*') {
                $resolved = $allPermissions;
                break;
            }

            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                $matches = array_filter(
                    $allPermissions,
                    static fn (string $name): bool => str_starts_with($name, $prefix),
                );
                $resolved = array_merge($resolved, $matches);

                continue;
            }

            $resolved[] = $pattern;
        }

        return array_values(array_unique($resolved));
    }
}
