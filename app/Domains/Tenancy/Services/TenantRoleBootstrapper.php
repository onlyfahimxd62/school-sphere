<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Services;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\App;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the canonical tenant role catalog for a freshly provisioned
 * tenant. Called from {@see TenantProvisioner} when a new tenant is born
 * and from {@see DemoTenantSeeder} when the demo tenant is bootstrapped.
 *
 * Wildcards in the role catalog (e.g. "students.*") are expanded against
 * the live permission table so newly added permissions are picked up.
 */
final class TenantRoleBootstrapper
{
    public function bootstrap(Tenant $tenant): void
    {
        $registrar = App::make(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenant->id);

        $allPermissions = Permission::query()->pluck('name')->all();

        foreach (config('roles.tenant') as $name => $patterns) {
            /** @var Role $role */
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
                'team_id' => $tenant->id,
            ]);

            $role->syncPermissions($this->expand($patterns, $allPermissions));
        }

        $registrar->forgetCachedPermissions();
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
                return $allPermissions;
            }

            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                foreach ($allPermissions as $candidate) {
                    if (str_starts_with($candidate, $prefix)) {
                        $resolved[] = $candidate;
                    }
                }

                continue;
            }

            $resolved[] = $pattern;
        }

        return array_values(array_unique($resolved));
    }
}
