<?php

declare(strict_types=1);

namespace App\Domains\Communication\Drivers;

interface SmsDriver
{
    /**
     * Send an SMS to a single E.164-style number. Returns the upstream
     * message id on success; throws on failure.
     */
    public function send(string $to, string $body, ?string $senderId = null): string;
}
