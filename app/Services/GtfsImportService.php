<?php

namespace App\Services;

use App\Models\BusStop;
use App\Models\Route;
use App\Models\Trip;
use App\Models\StopTime;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ZipArchive;
use Exception;

class GtfsImportService
{
    protected string $gtfsUrl;
    protected string $tempDir;

    public function __construct()
    {
        $this->gtfsUrl = config('services.gtfs.static_url');
        $this->tempDir = storage_path('app/temp/gtfs');
    }

    /**
     * Import complet des données GTFS
     */
    public function import(): array
    {
        $results = [
            'stops' => 0,
            'routes' => 0,
            'trips' => 0,
            'stop_times' => 0,
            'errors' => [],
        ];

        try {
            DB::beginTransaction();

            // Télécharger et extraire les données
            $gtfsPath = $this->downloadAndExtract();

            // Importer dans l'ordre de dépendance
            $results['stops'] = $this->importStops($gtfsPath);
            $results['routes'] = $this->importRoutes($gtfsPath);
            $results['trips'] = $this->importTrips($gtfsPath);
            $results['stop_times'] = $this->importStopTimes($gtfsPath);

            // Lier les arrêts et les lignes
            $this->linkStopsAndRoutes($gtfsPath);

            DB::commit();

            // Nettoyer les fichiers temporaires
            $this->cleanup($gtfsPath);

            Log::info('GTFS import completed successfully', $results);

        } catch (Exception $e) {
            DB::rollBack();
            $results['errors'][] = $e->getMessage();
            Log::error('GTFS import failed', ['error' => $e->getMessage()]);
        }

        return $results;
    }

    /**
     * Télécharger et extraire le fichier GTFS
     */
    protected function downloadAndExtract(): string
    {
        // Créer le dossier temp si nécessaire
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }

        $zipPath = $this->tempDir . '/gtfs.zip';

        // Télécharger le fichier
        $response = Http::timeout(300)->get($this->gtfsUrl);

        if (!$response->successful()) {
            throw new Exception('Failed to download GTFS file');
        }

        file_put_contents($zipPath, $response->body());

        // Extraire
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new Exception('Failed to open GTFS zip file');
        }

        $extractPath = $this->tempDir . '/extracted';
        $zip->extractTo($extractPath);
        $zip->close();

        return $extractPath;
    }

    /**
     * Importer les arrêts
     */
    protected function importStops(string $gtfsPath): int
    {
        $stops = $this->parseCsv($gtfsPath . '/stops.txt');
        $count = 0;

        foreach ($stops as $stop) {
            BusStop::updateOrCreate(
                ['stop_id' => $stop['stop_id']],
                [
                    'stop_code' => $stop['stop_code'] ?? null,
                    'stop_name' => $stop['stop_name'],
                    'stop_lat' => $stop['stop_lat'],
                    'stop_lon' => $stop['stop_lon'],
                    'zone_id' => $stop['zone_id'] ?? null,
                    'stop_desc' => $stop['stop_desc'] ?? null,
                    'stop_url' => $stop['stop_url'] ?? null,
                    'location_type' => $stop['location_type'] ?? '0',
                    'parent_station' => $stop['parent_station'] ?? null,
                    'wheelchair_boarding' => $stop['wheelchair_boarding'] ?? '0',
                    'platform_code' => $stop['platform_code'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Importer les lignes
     */
    protected function importRoutes(string $gtfsPath): int
    {
        $routes = $this->parseCsv($gtfsPath . '/routes.txt');
        $count = 0;

        foreach ($routes as $route) {
            Route::updateOrCreate(
                ['route_id' => $route['route_id']],
                [
                    'agency_id' => $route['agency_id'] ?? null,
                    'route_short_name' => $route['route_short_name'],
                    'route_long_name' => $route['route_long_name'],
                    'route_desc' => $route['route_desc'] ?? null,
                    'route_type' => $route['route_type'],
                    'route_url' => $route['route_url'] ?? null,
                    'route_color' => $route['route_color'] ?? null,
                    'route_text_color' => $route['route_text_color'] ?? null,
                    'route_sort_order' => $route['route_sort_order'] ?? 0,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Importer les trajets
     */
    protected function importTrips(string $gtfsPath): int
    {
        $trips = $this->parseCsv($gtfsPath . '/trips.txt');
        $count = 0;

        foreach ($trips as $trip) {
            $route = Route::where('route_id', $trip['route_id'])->first();
            if (!$route) continue;

            Trip::updateOrCreate(
                ['trip_id' => $trip['trip_id']],
                [
                    'route_id' => $route->id,
                    'service_id' => $trip['service_id'],
                    'trip_headsign' => $trip['trip_headsign'] ?? null,
                    'trip_short_name' => $trip['trip_short_name'] ?? null,
                    'direction_id' => $trip['direction_id'] ?? null,
                    'block_id' => $trip['block_id'] ?? null,
                    'shape_id' => $trip['shape_id'] ?? null,
                    'wheelchair_accessible' => $trip['wheelchair_accessible'] ?? '0',
                    'bikes_allowed' => $trip['bikes_allowed'] ?? '0',
        ]
            );
            $count++;
        }   

return $count;
}

/**
 * Importer les horaires
 */
protected function importStopTimes(string $gtfsPath): int
{
    $stopTimes = $this->parseCsv($gtfsPath . '/stop_times.txt');
    $count = 0;
    $batch = [];

    foreach ($stopTimes as $stopTime) {
        $trip = Trip::where('trip_id', $stopTime['trip_id'])->first();
        $busStop = BusStop::where('stop_id', $stopTime['stop_id'])->first();

        if (!$trip || !$busStop) continue;

        $batch[] = [
            'trip_id' => $trip->id,
            'bus_stop_id' => $busStop->id,
            'arrival_time' => $stopTime['arrival_time'],
            'departure_time' => $stopTime['departure_time'],
            'stop_sequence' => $stopTime['stop_sequence'],
            'stop_headsign' => $stopTime['stop_headsign'] ?? null,
            'pickup_type' => $stopTime['pickup_type'] ?? '0',
            'drop_off_type' => $stopTime['drop_off_type'] ?? '0',
            'shape_dist_traveled' => $stopTime['shape_dist_traveled'] ?? null,
            'timepoint' => $stopTime['timepoint'] ?? true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Insert par batch de 1000
        if (count($batch) >= 1000) {
            StopTime::insert($batch);
            $count += count($batch);
            $batch = [];
        }
    }

    // Insérer le reste
    if (!empty($batch)) {
        StopTime::insert($batch);
        $count += count($batch);
    }

    return $count;
}

/**
 * Lier les arrêts et les lignes via la table pivot
 */
protected function linkStopsAndRoutes(string $gtfsPath): void
{
    DB::statement("
        INSERT INTO stop_routes (bus_stop_id, route_id, trips_count, created_at, updated_at)
        SELECT DISTINCT
            bs.id as bus_stop_id,
            r.id as route_id,
            COUNT(DISTINCT t.id) as trips_count,
            NOW() as created_at,
            NOW() as updated_at
        FROM stop_times st
        INNER JOIN trips t ON st.trip_id = t.id
        INNER JOIN routes r ON t.route_id = r.id
        INNER JOIN bus_stops bs ON st.bus_stop_id = bs.id
        GROUP BY bs.id, r.id
        ON CONFLICT (bus_stop_id, route_id) 
        DO UPDATE SET 
            trips_count = EXCLUDED.trips_count,
            updated_at = EXCLUDED.updated_at
    ");
}

/**
 * Parser un fichier CSV GTFS
 */
protected function parseCsv(string $filePath): array
{
    if (!file_exists($filePath)) {
        return [];
    }

    $data = [];
    $handle = fopen($filePath, 'r');
    $headers = fgetcsv($handle);

    while (($row = fgetcsv($handle)) !== false) {
        $data[] = array_combine($headers, $row);
    }

    fclose($handle);
    return $data;
}

/**
 * Nettoyer les fichiers temporaires
 */
protected function cleanup(string $path): void
{
    if (is_dir($path)) {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isDir() ? rmdir($file) : unlink($file);
        }

        rmdir($path);
    }
}

}
