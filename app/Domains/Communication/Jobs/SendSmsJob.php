<?php

declare(strict_types=1);

namespace App\Domains\Communication\Jobs;

use App\Domains\Communication\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Queued SMS dispatcher. Reads tenant's SMS quota, sends through the
 * configured driver, and decrements quota atomically. Designed for the
 * cPanel-friendly database queue driver — the worker is started by the
 * Laravel scheduler each minute.
 */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;
    public int $backoff = 60;

    public function __construct(
        public readonly int $tenantId,
        public readonly string $to,
        public readonly string $body,
        public readonly ?string $templateCode = null,
        public readonly ?string $driverName = null,
    ) {
    }

    public function handle(SmsService $service): void
    {
        DB::transaction(function () use ($service): void {
            $quota = DB::table('sms_quotas')
                ->where('tenant_id', $this->tenantId)
                ->lockForUpdate()
                ->first();

            if ($quota !== null && $quota->balance <= 0) {
                $this->fail(new \RuntimeException('SMS quota exhausted for tenant'));

                return;
            }

            $reference = $service->driver($this->driverName)->send($this->to, $this->body);

            DB::table('sms_logs')->insert([
                'tenant_id' => $this->tenantId,
                'recipient' => $this->to,
                'body' => $this->body,
                'template_code' => $this->templateCode,
                'driver' => $this->driverName ?? config('services.sms.driver'),
                'reference' => $reference,
                'status' => 'sent',
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($quota !== null) {
                DB::table('sms_quotas')
                    ->where('id', $quota->id)
                    ->update([
                        'balance' => $quota->balance - 1,
                        'used_total' => $quota->used_total + 1,
                        'updated_at' => now(),
                    ]);
            }
        });
    }
}
