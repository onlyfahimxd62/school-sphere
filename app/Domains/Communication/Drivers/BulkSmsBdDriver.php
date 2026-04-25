<?php

declare(strict_types=1);

namespace App\Domains\Communication\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class BulkSmsBdDriver implements SmsDriver
{
    public function send(string $to, string $body, ?string $senderId = null): string
    {
        $response = Http::get((string) config('services.sms.bulksmsbd.base_url'), [
            'api_key' => (string) config('services.sms.bulksmsbd.api_key'),
            'type' => 'text',
            'number' => $to,
            'senderid' => $senderId ?? (string) config('services.sms.bulksmsbd.sender_id'),
            'message' => $body,
        ]);

        $body = $response->body();

        if (! $response->ok() || ! str_contains($body, '202')) {
            throw new RuntimeException('BulkSMSBD send failed: ' . $body);
        }

        return md5($body . microtime());
    }
}
