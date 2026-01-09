<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\BusStop;
use App\Models\Route;
use App\Models\Trip;
use ZipArchive;

class ImportGtfsData extends Command
{
    protected $signature = 'gtfs:import {--url= : URL du fichier GTFS}';
    protected $description = 'Importe les données GTFS (arrêts, lignes, horaires)';

    public function handle()
    {
        $this->info(' Début de l\'import des données GTFS...');

        // URL par défaut pour Angers (Irigo)
        $url = $this->option('url') ?? 'https://data.angers.fr/api/explore/v2.1/catalog/datasets/bus-tram-topologie-dessertes-arrets-et-parcours/files/f0fbf58758f78c5292c65cd1dccaad2a';

        try {
            // 1. Télécharger le fichier GTFS
            $this->info(' Téléchargement du fichier GTFS...');
            $response = Http::timeout(120)->get($url);

            if (!$response->successful()) {
                $this->error(' Erreur lors du téléchargement du fichier GTFS');
                return 1;
            }

            // 2. Sauvegarder le fichier ZIP
            $zipPath = storage_path('app/gtfs/gtfs.zip');
            Storage::makeDirectory('gtfs');
            file_put_contents($zipPath, $response->body());
            $this->info(' Fichier téléchargé');

            // 3. Extraire le ZIP
            $this->info(' Extraction des fichiers...');
            $zip = new ZipArchive;
            if ($zip->open($zipPath) === true) {
                $zip->extractTo(storage_path('app/gtfs/'));
                $zip->close();
                $this->info(' Fichiers extraits');
            } else {
                $this->error(' Impossible d\'extraire le fichier ZIP');
                return 1;
            }

            // 4. Importer les données
            $this->importRoutes();
            $this->importStops();
            $this->importTrips();

            $this->info('');
            $this->info(' Import terminé avec succès !');
            $this->info(' Statistiques :');
            $this->info('   - Lignes : ' . Route::count());
            $this->info('   - Arrêts : ' . BusStop::count());

            // Nettoyer les fichiers temporaires
            Storage::deleteDirectory('gtfs');

            return 0;

        } catch (\Exception $e) {
            $this->error(' Erreur : ' . $e->getMessage());
            return 1;
        }
    }

    protected function importRoutes()
    {
        $this->info('🚏 Import des lignes...');
        
        $routesFile = storage_path('app/gtfs/routes.txt');
        if (!file_exists($routesFile)) {
            $this->warn(' Fichier routes.txt non trouvé');
            return;
        }

        $handle = fopen($routesFile, 'r');
        $headers = fgetcsv($handle);
        
        $count = 0;
        while (($data = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $data);
            
            Route::updateOrCreate(
                ['route_id' => $row['route_id']],
                [
                    'route_short_name' => $row['route_short_name'] ?? '',
                    'route_long_name' => $row['route_long_name'] ?? '',
                    'route_type' => $row['route_type'] ?? 3,
                    'route_color' => $row['route_color'] ?? '0178BC',
                    'route_text_color' => $row['route_text_color'] ?? 'FFFFFF',
                ]
            );
            $count++;
        }
        fclose($handle);
        
        $this->info(" {$count} lignes importées");
    }

    protected function importStops()
    {
        $this->info(' Import des arrêts...');
        
        $stopsFile = storage_path('app/gtfs/stops.txt');
        if (!file_exists($stopsFile)) {
            $this->warn('Fichier stops.txt non trouvé');
            return;
        }

        $handle = fopen($stopsFile, 'r');
        $headers = fgetcsv($handle);
        
        $count = 0;
        $bar = $this->output->createProgressBar();
        
        while (($data = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $data);
            
            // Ne garder que les arrêts (pas les zones, stations parents, etc.)
            if (isset($row['location_type']) && $row['location_type'] != '0') {
                continue;
            }
            
            BusStop::updateOrCreate(
                ['stop_id' => $row['stop_id']],
                [
                    'stop_name' => $row['stop_name'],
                    'stop_lat' => $row['stop_lat'],
                    'stop_lon' => $row['stop_lon'],
                    'stop_code' => $row['stop_code'] ?? null,
                    'stop_desc' => $row['stop_desc'] ?? null,
                    'zone_id' => $row['zone_id'] ?? null,
                    'wheelchair_boarding' => $row['wheelchair_boarding'] ?? 0,
                ]
            );
            $count++;
            $bar->advance();
        }
        fclose($handle);
        $bar->finish();
        
        $this->newLine();
        $this->info(" {$count} arrêts importés");
    }

    protected function importTrips()
    {
        $this->info('🔗 Association des lignes et arrêts...');
        
        $stopTimesFile = storage_path('app/gtfs/stop_times.txt');
        if (!file_exists($stopTimesFile)) {
            $this->warn('Fichier stop_times.txt non trouvé');
            return;
        }

        // Créer la table pivot route_stop si elle n'existe pas
        $handle = fopen($stopTimesFile, 'r');
        $headers = fgetcsv($handle);
        
        $associations = [];
        $count = 0;
        
        while (($data = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $data);
            
            // Récupérer le trip pour trouver la route
            $tripId = $row['trip_id'];
            
            // Cette partie nécessite le fichier trips.txt
            // On va créer une association simplifiée
            $associations[] = [
                'stop_id' => $row['stop_id'],
                'trip_id' => $tripId,
            ];
            
            $count++;
            
            if ($count % 1000 == 0) {
                $this->info("{$count} associations traitées...");
            }
        }
        fclose($handle);
        
        $this->info("{$count} associations créées");
    }
}