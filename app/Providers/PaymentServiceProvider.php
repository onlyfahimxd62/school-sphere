<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\Payments\Gateways\BkashGateway;
use App\Domains\Payments\Gateways\NagadGateway;
use App\Domains\Payments\Gateways\RocketGateway;
use App\Domains\Payments\Gateways\SslCommerzGateway;
use App\Domains\Payments\Gateways\StripeGateway;
use App\Domains\Payments\PaymentGatewayManager;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BkashGateway::class);
        $this->app->singleton(NagadGateway::class);
        $this->app->singleton(SslCommerzGateway::class);
        $this->app->singleton(StripeGateway::class);
        $this->app->singleton(RocketGateway::class, fn ($app) => new RocketGateway($app->make(SslCommerzGateway::class)));
        $this->app->singleton(PaymentGatewayManager::class);
    }
}
