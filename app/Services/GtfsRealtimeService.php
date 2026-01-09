<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GtfsRealtimeService
{
    protected string $realtimeUrl;

    public function __construct()
    {
        $this->realtimeUrl = config('services.gtfs.realtime_url');
    }

    /**
     * Récupérer les prochains passages à un arrêt
     */
    public function getNextDepartures(string $stopId, int $limit = 5): array
    {
        $cacheKey = "departures_{$stopId}";
        
        return Cache::remember($cacheKey, 60, function() use ($stopId, $limit) {
            try {
                $response = Http::timeout(5)->get($this->realtimeUrl, [
                    'where' => "stop_id=\"{$stopId}\"",
                    'limit' => $limit * 2, // Récupérer plus pour filtrer
                ]);
                
                if (!$response->successful()) {
                    return [];
                }
                
                $data = $response->json();
                
                return $this->parseRealtimeData($data, $limit);
                
            } catch (\Exception $e) {
                Log::warning('Failed to fetch realtime data', [
                    'stop_id' => $stopId,
                    'error' => $e->getMessage()
                ]);
                return [];
            }
        });
    }

    /**
     * Parser les données temps réel
     */
    protected function parseRealtimeData(array $data, int $limit): array
    {
        if (!isset($data['records'])) {
            return [];
        }

        $departures = [];
        $now = now();

        foreach ($data['records'] as $record) {
            if (!isset($record['fields'])) {
                continue;
            }

            $fields = $record['fields'];
            
            // Parser l'heure de départ
            if (!isset($fields['departure_time'])) {
                continue;
            }

            $departureTime = $this->parseTime($fields['departure_time']);
            
            if (!$departureTime || $departureTime < $now) {
                continue;
            }

            $departures[] = [
                'route_short_name' => $fields['route_short_name'] ?? '',
                'route_long_name' => $fields['route_long_name'] ?? '',
                'trip_headsign' => $fields['trip_headsign'] ?? '',
                'departure_time' => $departureTime->format('H:i'),
                'minutes_until' => round($now->diffInMinutes($departureTime)),
                'route_color' => $fields['route_color'] ?? null,
            ];

            if (count($departures) >= $limit) {
                break;
            }
        }

        return $departures;
    }

    /**
     * Parser une heure GTFS (peut dépasser 24h)
     */
    protected function parseTime(string $time): ?\Carbon\Carbon
    {
        try {
            list($hours, $minutes, $seconds) = explode(':', $time);
            
            $date = now()->startOfDay();
            
            // Gérer les heures > 24
            if ($hours >= 24) {
                $date->addDay();
                $hours = $hours - 24;
            }
            
            return $date->addHours($hours)->addMinutes($minutes);
        } catch (\Exception $e) {
            return null;
        }
    }
}