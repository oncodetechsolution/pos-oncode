<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    

    protected function schedule(Schedule $schedule): void
    {
        // ✅ Schedule for tenant-specific backups
        // Runs daily at 2:00 AM server time.
        $schedule->command('db:daily-backup')->dailyAt('02:00');

        // ✅ Schedule for the full superadmin backup
        // Runs daily at 2:10 AM server time (staggered to avoid overlap).
        $schedule->command('db:superadmin-backup')->dailyAt('02:10');

        // ✅ NEW: Schedule for sending recurring invoice emails
        // Runs daily at 9:00 AM server time.
        $schedule->command('invoices:send-recurring')->dailyAt('09:00');
    }


    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
