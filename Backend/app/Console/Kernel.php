<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        // Day-before reminders: sent from 8:00 AM, discarded at 9:00 PM (needs a cron job running schedule:run)
        $schedule->command('reminders:services')->everyFifteenMinutes();

        // Down payment reminders and cancelling unpaid bookings (also runs when the secretary or parishioner opens their lists)
        $schedule->command('downpayments:enforce')->everyFifteenMinutes();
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
