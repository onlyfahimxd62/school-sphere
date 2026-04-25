<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Tenancy\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'starter',
                'name' => 'Starter',
                'billing_cycle' => 'monthly',
                'price' => 1500,
                'currency' => 'BDT',
                'trial_days' => 14,
                'max_students' => 200,
                'max_staff' => 30,
                'max_branches' => 1,
                'included_sms' => 500,
                'included_storage_mb' => 1024,
                'mobile_app' => false,
                'white_label' => false,
                'custom_domain' => false,
                'priority_support' => false,
                'features' => ['admissions', 'attendance', 'fees', 'exam'],
                'is_public' => true,
                'sort_order' => 10,
            ],
            [
                'code' => 'standard',
                'name' => 'Standard',
                'billing_cycle' => 'monthly',
                'price' => 3500,
                'currency' => 'BDT',
                'trial_days' => 14,
                'max_students' => 800,
                'max_staff' => 120,
                'max_branches' => 2,
                'included_sms' => 3000,
                'included_storage_mb' => 5120,
                'mobile_app' => true,
                'white_label' => false,
                'custom_domain' => false,
                'priority_support' => false,
                'features' => ['admissions', 'attendance', 'fees', 'exam', 'library', 'transport', 'sms', 'lms'],
                'is_public' => true,
                'sort_order' => 20,
            ],
            [
                'code' => 'pro',
                'name' => 'Pro',
                'billing_cycle' => 'monthly',
                'price' => 7500,
                'currency' => 'BDT',
                'trial_days' => 14,
                'max_students' => 3000,
                'max_staff' => 400,
                'max_branches' => 5,
                'included_sms' => 10000,
                'included_storage_mb' => 20480,
                'mobile_app' => true,
                'white_label' => true,
                'custom_domain' => true,
                'priority_support' => true,
                'features' => [
                    'admissions', 'attendance', 'fees', 'exam', 'library',
                    'transport', 'hostel', 'inventory', 'sms', 'lms', 'reports',
                ],
                'is_public' => true,
                'sort_order' => 30,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'billing_cycle' => 'monthly',
                'price' => 25000,
                'currency' => 'BDT',
                'trial_days' => 30,
                'max_students' => 999999,
                'max_staff' => 999999,
                'max_branches' => 999999,
                'included_sms' => 100000,
                'included_storage_mb' => 102400,
                'mobile_app' => true,
                'white_label' => true,
                'custom_domain' => true,
                'priority_support' => true,
                'features' => [
                    'admissions', 'attendance', 'fees', 'exam', 'library',
                    'transport', 'hostel', 'inventory', 'sms', 'lms', 'reports',
                    'api', 'sso', 'audit_export', 'priority_support',
                ],
                'is_public' => false,
                'sort_order' => 40,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }

        $this->command->info('Plans seeded.');
    }
}
