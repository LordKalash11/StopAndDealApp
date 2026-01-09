<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Import GTFS quotidien (la nuit)
        $schedule->command('gtfs:import')->dailyAt('03:00');
        
        // Rafraîchir les conversations toutes les 5 minutes
        $schedule->command('conversations:refresh')->everyFiveMinutes();
        
        // Nettoyer les annonces expirées
        $schedule->call(function () {
            \App\Models\Listing::where('status', 'available')
                ->where('expires_at', '<', now())
                ->update(['status' => 'cancelled']);
        })->daily();
        
        // Envoyer les alertes pour les recherches sauvegardées
        $schedule->call(function () {
            // Logique d'envoi des alertes
        })->daily();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
