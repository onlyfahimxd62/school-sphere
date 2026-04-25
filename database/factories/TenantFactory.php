<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Tenancy\Models\Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->company() . ' School';

        return [
            'name' => $name,
            'subdomain' => Str::slug($name) . '-' . fake()->numerify('###'),
            'status' => Tenant::STATUS_TRIAL,
            'timezone' => 'Asia/Dhaka',
            'locale' => 'bn',
            'currency' => 'BDT',
            'trial_ends_at' => now()->addDays(14),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => Tenant::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);
    }
}
