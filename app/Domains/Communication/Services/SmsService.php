<?php

declare(strict_types=1);

namespace App\Domains\Communication\Services;

use App\Domains\Communication\Drivers\BulkSmsBdDriver;
use App\Domains\Communication\Drivers\SmsDriver;
use App\Domains\Communication\Drivers\SslWirelessSmsDriver;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class SmsService
{
    public function __construct(private readonly Container $container)
    {
    }

    public function driver(?string $name = null): SmsDriver
    {
        $name ??= (string) config('services.sms.driver', 'sslwireless');

        return match ($name) {
            'sslwireless' => $this->container->make(SslWirelessSmsDriver::class),
            'bulksmsbd' => $this->container->make(BulkSmsBdDriver::class),
            default => throw new InvalidArgumentException("Unknown SMS driver: {$name}"),
        };
    }
}
