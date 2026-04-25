<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Tenancy\Models\Plan;
use App\Domains\Tenancy\Models\Subscription;
use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Services\TenantRoleBootstrapper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = App::make(PermissionRegistrar::class);

        // 1. SaaS super-admin (no tenant). Ensure SaaS roles exist first.
        $registrar->setPermissionsTeamId(null);

        $allPermissions = Permission::query()->pluck('name')->all();

        foreach (config('roles.saas') as $name => $patterns) {
            /** @var Role $role */
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
                'team_id' => null,
            ]);
            $resolved = [];
            foreach ($patterns as $pattern) {
                if ($pattern === '*') {
                    $resolved = $allPermissions;
                    break;
                }
                if (str_ends_with($pattern, '.*')) {
                    $prefix = substr($pattern, 0, -1);
                    foreach ($allPermissions as $p) {
                        if (str_starts_with($p, $prefix)) {
                            $resolved[] = $p;
                        }
                    }
                } else {
                    $resolved[] = $pattern;
                }
            }
            $role->syncPermissions(array_values(array_unique($resolved)));
        }

        $registrar->forgetCachedPermissions();

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'admin@schoolsphere.test'],
            [
                'name' => 'Platform Admin',
                'tenant_id' => null,
                'phone' => '+8801700000000',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_SAAS,
                'locale' => 'en',
                'timezone' => 'Asia/Dhaka',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $superAdmin->syncRoles(['super_admin']);

        // 2. Demo tenant on the Pro plan.
        $plan = Plan::query()->where('code', 'pro')->firstOrFail();

        $tenant = Tenant::query()->updateOrCreate(
            ['subdomain' => config('tenancy.demo.subdomain', 'demo')],
            [
                'name' => config('tenancy.demo.name', 'Demo High School'),
                'plan_id' => $plan->id,
                'status' => Tenant::STATUS_ACTIVE,
                'timezone' => 'Asia/Dhaka',
                'locale' => 'bn',
                'currency' => 'BDT',
                'activated_at' => now(),
            ],
        );

        Subscription::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'plan_id' => $plan->id],
            [
                'status' => 'active',
                'billing_cycle' => 'monthly',
                'current_period_starts_at' => now()->startOfMonth(),
                'current_period_ends_at' => now()->endOfMonth(),
            ],
        );

        // 3. Bootstrap tenant role catalog so the owner can be assigned.
        App::make(TenantRoleBootstrapper::class)->bootstrap($tenant);

        // 4. Tenant owner.
        $registrar->setPermissionsTeamId($tenant->id);

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@demo.schoolsphere.test'],
            [
                'name' => 'Demo Owner',
                'tenant_id' => $tenant->id,
                'phone' => '+8801800000001',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_STAFF,
                'locale' => 'bn',
                'timezone' => 'Asia/Dhaka',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $owner->syncRoles(['owner']);

        $tenant->forceFill(['owner_user_id' => $owner->id])->save();

        $registrar->forgetCachedPermissions();

        $this->command->info('Demo tenant seeded.');
        $this->command->line('  super-admin login: admin@schoolsphere.test / password');
        $this->command->line('  tenant owner login: owner@demo.schoolsphere.test / password');
    }
}
