<?php

namespace App\Services;

use App\Models\BusStop;
use App\Models\Listing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class GeographicSearchService
{
    /**
     * Rechercher les annonces à proximité
     */
    public function searchListingsNearby(
        float $lat, 
        float $lon, 
        float $radiusKm = 10,
        array $filters = []
    ): array {
        $cacheKey = $this->buildCacheKey('listings', $lat, $lon, $radiusKm, $filters);

        return Cache::remember($cacheKey, 300, function() use ($lat, $lon, $radiusKm, $filters) {
            $query = Listing::query()
                ->select('listings.*')
                ->selectRaw("
                    ROUND(
                        ST_Distance(
                            bs.location,
                            ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                        )
                    ) as distance_meters
                ", [$lon, $lat])
                ->join('bus_stops as bs', 'listings.bus_stop_id', '=', 'bs.id')
                ->whereRaw("
                    ST_DWithin(
                        bs.location,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                        ?
                    )
                ", [$lon, $lat, $radiusKm * 1000])
                ->available()
                ->published()
                ->with(['user', 'category', 'busStop', 'primaryImage']);

            // Appliquer les filtres
            $this->applyFilters($query, $filters);

            return $query->orderBy('distance_meters')
                ->orderByDesc('is_featured')
                ->orderByDesc('created_at')
                ->limit(100)
                ->get()
                ->toArray();
        });
    }

    /**
     * Rechercher les arrêts à proximité
     */
    public function searchStopsNearby(float $lat, float $lon, float $radiusKm = 5): array
    {
        return DB::select("
            SELECT 
                id,
                stop_id,
                stop_name,
                stop_code,
                stop_lat,
                stop_lon,
                listings_count,
                ROUND(
                    ST_Distance(
                        location,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                    )
                ) as distance_meters,
                (
                    SELECT STRING_AGG(r.route_short_name, ', ' ORDER BY r.route_short_name)
                    FROM stop_routes sr
                    INNER JOIN routes r ON sr.route_id = r.id
                    WHERE sr.bus_stop_id = bus_stops.id
                ) as routes_list
            FROM bus_stops
            WHERE ST_DWithin(
                location,
                ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                ?
            )
            ORDER BY distance_meters ASC
            LIMIT 50
        ", [$lon, $lat, $lon, $lat, $radiusKm * 1000]);
    }

    /**
     * Recherche intelligente avec scoring
     */
    public function intelligentSearch(
        string $searchTerm,
        float $lat,
        float $lon,
        float $radiusKm = 10,
        array $filters = []
    ): array {
        $query = Listing::query()
            ->select('listings.*')
            ->selectRaw("
                ROUND(
                    ST_Distance(
                        bs.location,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                    )
                ) as distance_meters,
                (
                    ts_rank(
                        to_tsvector('french', listings.title || ' ' || listings.description),
                        plainto_tsquery('french', ?)
                    ) * 10 +
                    CASE 
                        WHEN listings.created_at > NOW() - INTERVAL '7 days' THEN 2
                        WHEN listings.created_at > NOW() - INTERVAL '30 days' THEN 1
                        ELSE 0
                    END +
                    CASE WHEN listings.is_featured THEN 3 ELSE 0 END +
                    CASE WHEN listings.is_urgent THEN 2 ELSE 0 END +
                    GREATEST(0, 5 - (ST_Distance(
                        bs.location,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                    ) / 1000))
                ) as relevance_score
            ", [$lon, $lat, $searchTerm, $lon, $lat])
            ->join('bus_stops as bs', 'listings.bus_stop_id', '=', 'bs.id')
            ->whereRaw("
                ST_DWithin(
                    bs.location,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                    ?
                )
            ", [$lon, $lat, $radiusKm * 1000])
            ->whereRaw(
                "to_tsvector('french', listings.title || ' ' || listings.description) @@ plainto_tsquery('french', ?)",
                [$searchTerm]
            )
            ->available()
            ->published()
            ->with(['user', 'category', 'busStop', 'primaryImage']);

        $this->applyFilters($query, $filters);

        return $query->orderByDesc('relevance_score')
            ->limit(50)
            ->get()
            ->toArray();
    }

    /**
     * Trouver l'arrêt le plus proche
     */
    public function findNearestStop(float $lat, float $lon): ?BusStop
    {
        return BusStop::selectRaw("
            *,
            ROUND(
                ST_Distance(
                    location,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                )
            ) as distance_meters
        ", [$lon, $lat])
        ->whereRaw("
            ST_DWithin(
                location,
                ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                5000
            )
        ", [$lon, $lat])
        ->orderBy('distance_meters')
        ->first();
    }

    /**
     * Appliquer les filtres de recherche
     */
    protected function applyFilters($query, array $filters): void
    {
        if (!empty($filters['category_id'])) {
            $query->where('listings.category_id', $filters['category_id']);
        }

        if (!empty($filters['min_price'])) {
            $query->where('listings.price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('listings.price', '<=', $filters['max_price']);
        }

        if (!empty($filters['condition'])) {
            $query->where('listings.condition', $filters['condition']);
        }

        if (!empty($filters['route_id'])) {
            $query->whereExists(function($q) use ($filters) {
                $q->select(DB::raw(1))
                  ->from('stop_routes')
                  ->whereColumn('stop_routes.bus_stop_id', 'listings.bus_stop_id')
                  ->where('stop_routes.route_id', $filters['route_id']);
            });
        }

        if (!empty($filters['is_urgent'])) {
            $query->where('listings.is_urgent', true);
        }
    }

    /**
     * Construire une clé de cache
     */
    protected function buildCacheKey(string $type, float $lat, float $lon, float $radius, array $filters = []): string
    {
        $filtersHash = md5(json_encode($filters));
        return "geo_search:{$type}:{$lat}:{$lon}:{$radius}:{$filtersHash}";
    }
}
