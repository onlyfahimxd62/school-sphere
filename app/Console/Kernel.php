<?php

declare(strict_types=1);

namespace App\Console;

use App\Domains\Fees\Jobs\GenerateMonthlyFeeBillsJob;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Process queued jobs every minute. The cPanel cron entry runs
        // `php artisan schedule:run`, which in turn fires this command.
        $schedule->command('queue:work --stop-when-empty --tries=3 --max-time=55')
            ->everyMinute()
            ->withoutOverlapping(5)
            ->runInBackground();

        // Daily housekeeping.
        $schedule->command('telescope:prune')->daily();
        $schedule->command('activitylog:clean')->daily();
        $schedule->command('auth:clear-resets')->daily();

        // Generate monthly fee bills on the 1st at 02:00 (Asia/Dhaka).
        $schedule->call(function (): void {
            $period = now()->format('Y-m');
            Tenant::query()->whereNull('deleted_at')->where('status', 'active')->each(function (Tenant $tenant) use ($period): void {
                GenerateMonthlyFeeBillsJob::dispatch($tenant->id, $period);
            });
        })->monthlyOn(1, '02:00');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
