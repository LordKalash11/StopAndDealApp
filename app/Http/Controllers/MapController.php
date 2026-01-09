<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\BusStop;
use App\Models\Route;
use App\Services\GeographicSearchService;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function __construct(
        protected GeographicSearchService $geoSearch
    ) {}

    /**
     * Afficher la carte interactive
     */
    public function index(Request $request)
    {
        $filters = $request->only(['category_id', 'route_id', 'min_price', 'max_price']);
        
        // Coordonnées par défaut (Angers)
        $defaultLat = config('app.default_latitude', 47.478419);
        $defaultLon = config('app.default_longitude', -0.563166);

        $categories = \App\Models\Category::active()->ordered()->get();
        $routes = Route::where('is_active', true)->orderBy('route_sort_order')->get();

        return view('map.index', compact('filters', 'defaultLat', 'defaultLon', 'categories', 'routes'));
    }

    /**
     * API pour récupérer les annonces pour la carte (AJAX)
     */
    public function listings(Request $request)
    {
        $request->validate([
            'bounds' => 'required|array',
            'bounds.north' => 'required|numeric',
            'bounds.south' => 'required|numeric',
            'bounds.east' => 'required|numeric',
            'bounds.west' => 'required|numeric',
        ]);

        $bounds = $request->bounds;
        
        // Calculer le centre et le rayon approximatif
        $centerLat = ($bounds['north'] + $bounds['south']) / 2;
        $centerLon = ($bounds['east'] + $bounds['west']) / 2;
        
        // Calculer le rayon approximatif en km
        $radius = $this->calculateRadius($bounds);

        $filters = $request->only(['category_id', 'route_id', 'min_price', 'max_price']);

        $listings = $this->geoSearch->searchListingsNearby(
            $centerLat,
            $centerLon,
            $radius,
            $filters
        );

        // Formater pour la carte
        $markers = collect($listings)->map(function($listing) {
            return [
                'id' => $listing['id'],
                'lat' => (float) $listing['bus_stop']['stop_lat'],
                'lon' => (float) $listing['bus_stop']['stop_lon'],
                'title' => $listing['title'],
                'price' => $listing['price_formatted'],
                'image' => $listing['primary_image_url'],
                'stop_name' => $listing['bus_stop']['stop_name'],
                'category' => $listing['category']['name'],
                'url' => route('listings.show', $listing['id']),
                'is_featured' => $listing['is_featured'],
                'is_urgent' => $listing['is_urgent'],
            ];
        });

        return response()->json(['markers' => $markers]);
    }

    /**
     * API pour récupérer les arrêts avec nombre d'annonces
     */
    public function stops(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lon' => 'required|numeric',
            'radius' => 'nullable|numeric|min:1|max:50',
        ]);

        $stops = $this->geoSearch->searchStopsNearby(
            $request->lat,
            $request->lon,
            $request->radius ?? 10
        );

        return response()->json(['stops' => $stops]);
    }

    /**
     * Calculer le rayon approximatif des bounds
     */
    protected function calculateRadius(array $bounds): float
    {
        $latDiff = abs($bounds['north'] - $bounds['south']);
        $lonDiff = abs($bounds['east'] - $bounds['west']);
        
        // Approximation simple : 111km par degré de latitude
        $radiusKm = max($latDiff, $lonDiff) * 111 / 2;
        
        // Limiter entre 1 et 50 km
        return max(1, min(50, $radiusKm));
    }
}