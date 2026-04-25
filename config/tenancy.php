<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Central domain
    |--------------------------------------------------------------------------
    |
    | The hostname under which the SaaS marketing site and super-admin live.
    | Each tenant gets a subdomain underneath this domain by default. When
    | running on cPanel, this will typically equal the customer's primary
    | domain (e.g. "schoolsphere.com.bd").
    |
    */
    'central_domain' => env('CENTRAL_DOMAIN', 'schoolsphere.test'),

    /*
    |--------------------------------------------------------------------------
    | Tenant features
    |--------------------------------------------------------------------------
    |
    | Default feature flags per tenant. These can be overridden on each
    | tenant row via `tenants.feature_flags` JSON. The plan-level features
    | win over tenant overrides when checked through the Plan::feature()
    | helper.
    |
    */
    'default_feature_flags' => [
        'admissions' => true,
        'attendance' => true,
        'fees' => true,
        'exam' => true,
        'lms' => false,
        'sms' => true,
        'mobile_app' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sample / demo tenant
    |--------------------------------------------------------------------------
    |
    | When seeding the database, this tenant is created automatically as a
    | playground for the super-admin to test new features without polluting
    | a real customer's data.
    |
    */
    'demo' => [
        'name' => 'Demo High School',
        'subdomain' => 'demo',
    ],

];
