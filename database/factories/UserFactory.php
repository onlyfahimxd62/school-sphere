<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Identity\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    private static ?string $rememberToken = null;

    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'phone' => '+8801' . fake()->numerify('#########'),
            'password' => Hash::make('password'),
            'remember_token' => self::$rememberToken ??= Str::random(10),
            'user_type' => User::TYPE_STAFF,
            'locale' => 'bn',
            'timezone' => 'Asia/Dhaka',
            'is_active' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => ['email_verified_at' => null]);
    }

    public function saas(): static
    {
        return $this->state(fn (): array => [
            'user_type' => User::TYPE_SAAS,
            'tenant_id' => null,
        ]);
    }
}
