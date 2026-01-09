<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshConversationsView extends Command
{
    protected $signature = 'conversations:refresh';
    protected $description = 'Rafraîchir la vue matérialisée des conversations';

    public function handle(): int
    {
        $this->info('Rafraîchissement de la vue conversations...');
        
        DB::statement('REFRESH MATERIALIZED VIEW CONCURRENTLY conversations');
        
        $this->info('✅ Vue rafraîchie avec succès !');
        
        return self::SUCCESS;
    }
}