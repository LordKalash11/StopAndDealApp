<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Http\Requests\SearchListingsRequest;
use App\Http\Resources\ListingResource;
use App\Http\Resources\ListingCollection;
use App\Services\GeographicSearchService;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(
        protected GeographicSearchService $geoSearch
    ) {
        $this->middleware('auth:sanctum')->except(['index', 'show', 'search']);
    }

    /**
     * Liste des annonces
     * GET /api/listings
     */
    public function index(SearchListingsRequest $request)
    {
        $query = Listing::with(['user', 'category', 'busStop', 'primaryImage'])
            ->available()
            ->published();

        // Appliquer les filtres
        if ($request->filled('q')) {
            $query->search($request->q);
        }

        if ($request->filled('category_id')) {
            $query->byCategory($request->category_id);
        }

        if ($request->filled('route_id')) {
            $query->byRoute($request->route_id);
        }

        if ($request->filled('bus_stop_id')) {
            $query->byStop($request->bus_stop_id);
        }

        if ($request->filled('min_price') || $request->filled('max_price')) {
            $query->priceRange($request->min_price, $request->max_price);
        }

        if ($request->filled('lat') && $request->filled('lon')) {
            $query->nearby($request->lat, $request->lon, $request->radius ?? 10);
        }

        // Tri
        $sort = $request->get('sort', 'recent');
        $query = $this->applySorting($query, $sort);

        $listings = $query->paginate($request->per_page ?? 20);

        return new ListingCollection($listings);
    }

    /**
     * Recherche géographique intelligente
     * POST /api/listings/search
     */
    public function search(SearchListingsRequest $request)
    {
        if (!$request->filled('lat') || !$request->filled('lon')) {
            return response()->json([
                'error' => 'Les coordonnées sont requises'
            ], 400);
        }

        $filters = $request->only([
            'category_id', 'min_price', 'max_price', 
            'condition', 'route_id', 'is_urgent'
        ]);

        if ($request->filled('q')) {
            $results = $this->geoSearch->intelligentSearch(
                $request->q,
                $request->lat,
                $request->lon,
                $request->radius ?? 10,
                $filters
            );
        } else {
            $results = $this->geoSearch->searchListingsNearby(
                $request->lat,
                $request->lon,
                $request->radius ?? 10,
                $filters
            );
        }

        return response()->json([
            'data' => $results,
            'meta' => [
                'total' => count($results),
                'search_center' => [
                    'lat' => $request->lat,
                    'lon' => $request->lon,
                ],
                'radius_km' => $request->radius ?? 10,
            ]
        ]);
    }

    /**
     * Détails d'une annonce
     * GET /api/listings/{id}
     */
    public function show(Listing $listing)
    {
        $listing->load([
            'user',
            'category',
            'busStop.routes',
            'images',
        ]);

        // Incrémenter les vues
        if (!auth('sanctum')->check() || !$listing->isOwnedBy(auth('sanctum')->user())) {
            $listing->incrementViews();
        }

        return new ListingResource($listing);
    }

    /**
     * Créer une annonce
     * POST /api/listings
     */
    public function store(Request $request)
    {
        // Validation et création similaires au web controller
        // À adapter selon vos besoins API
        
        return response()->json([
            'message' => 'Endpoint à implémenter'
        ], 501);
    }

    /**
     * Appliquer le tri
     */
    protected function applySorting($query, string $sort)
    {
        return match($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'popular' => $query->orderByDesc('views_count')->orderByDesc('favorites_count'),
            default => $query->orderByDesc('is_featured')
                            ->orderByDesc('is_urgent')
                            ->orderByDesc('created_at'),
        };
    }
}