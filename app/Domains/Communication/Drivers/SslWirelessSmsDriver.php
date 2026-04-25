<?php

declare(strict_types=1);

namespace App\Domains\Communication\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class SslWirelessSmsDriver implements SmsDriver
{
    public function send(string $to, string $body, ?string $senderId = null): string
    {
        $response = Http::asJson()
            ->post((string) config('services.sms.sslwireless.base_url'), [
                'api_token' => (string) config('services.sms.sslwireless.api_token'),
                'sid' => (string) config('services.sms.sslwireless.sid'),
                'msisdn' => $to,
                'sms' => $body,
                'csms_id' => (string) random_int(100000, 999999999),
            ]);

        if (! $response->ok() || strtolower((string) $response->json('status')) !== 'success') {
            throw new RuntimeException('SSL Wireless SMS failed: ' . $response->body());
        }

        return (string) $response->json('smsinfo.0.reference_id', $response->json('csms_id'));
    }
}
