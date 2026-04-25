<?php

declare(strict_types=1);

namespace App\Domains\Communication\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $bodyHtml,
        public readonly ?string $bodyText = null,
        public readonly ?string $fromAddress = null,
        public readonly ?string $fromName = null,
    ) {
    }

    public function handle(): void
    {
        Mail::send([], [], function (Email $message): void {
            $message->to($this->to)
                ->subject($this->subject)
                ->html($this->bodyHtml);

            if ($this->bodyText !== null) {
                $message->text($this->bodyText);
            }

            if ($this->fromAddress !== null) {
                $message->from($this->fromAddress, $this->fromName ?? '');
            }
        });
    }
}
