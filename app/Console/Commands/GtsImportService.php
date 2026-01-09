<?php

namespace App\Console\Commands;

use App\Services\GtfsImportService;
use Illuminate\Console\Command;

class ImportGtfsData extends Command
{
    protected $signature = 'gtfs:import {--fresh : Purger les données existantes}';
    protected $description = 'Importer les données GTFS depuis Irigo OpenData';

    public function handle(GtfsImportService $service): int
    {
        $this->info(' Début de l\'import GTFS...');
        
        if ($this->option('fresh')) {
            $this->warn(' Suppression des données existantes...');
            // Truncate tables
        }

        $this->info('Téléchargement des données...');
        
        $results = $service->import();
        
        $this->newLine();
        $this->info('Import terminé !');
        $this->table(
            ['Type', 'Nombre'],
            [
                ['Arrêts', $results['stops']],
                ['Lignes', $results['routes']],
                ['Trajets', $results['trips']],
                ['Horaires', $results['stop_times']],
            ]
        );
        
        if (!empty($results['errors'])) {
            $this->error('Erreurs rencontrées :');
            foreach ($results['errors'] as $error) {
                $this->error('  - ' . $error);
            }
            return self::FAILURE;
        }
        
        return self::SUCCESS;
    }
}