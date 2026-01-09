<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Category;
use App\Models\BusStop;
use App\Models\Route;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Requests\SearchListingsRequest;
use App\Services\GeographicSearchService;
use App\Services\ImageProcessingService;
use App\Services\GtfsRealtimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListingController extends Controller
{
    public function __construct(
        protected GeographicSearchService $geoSearch,
        protected ImageProcessingService $imageService,
        protected GtfsRealtimeService $gtfsRealtime
    ) {
        $this->middleware('auth')->except(['index', 'show', 'search']);
    }

    /**
     * Liste des annonces avec filtres
     */
    public function index(SearchListingsRequest $request)
    {
        $query = Listing::with(['user', 'category', 'busStop', 'primaryImage'])
            ->available()
            ->published();

        // Recherche par mot-clé
        if ($request->filled('q')) {
            $query->search($request->q);
        }

        // Filtres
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

        if ($request->filled('condition')) {
            $query->condition($request->condition);
        }

        // Recherche géographique
        if ($request->filled('lat') && $request->filled('lon')) {
            $query->nearby($request->lat, $request->lon, $request->radius);
        }

        // Tri
        $query = $this->applySorting($query, $request->sort);

        $listings = $query->paginate($request->per_page);

        // Données pour les filtres
        $categories = Category::active()->ordered()->get();
        $routes = Route::where('is_active', true)->orderBy('route_sort_order')->get();

        return view('listings.index', compact('listings', 'categories', 'routes'));
    }

    /**
     * Recherche géographique avancée
     */
    public function search(SearchListingsRequest $request)
    {
        $filters = $request->only([
            'category_id', 'min_price', 'max_price', 
            'condition', 'route_id', 'is_urgent'
        ]);

        if ($request->filled('q') && $request->filled('lat') && $request->filled('lon')) {
            // Recherche intelligente avec scoring
            $results = $this->geoSearch->intelligentSearch(
                $request->q,
                $request->lat,
                $request->lon,
                $request->radius,
                $filters
            );
        } elseif ($request->filled('lat') && $request->filled('lon')) {
            // Recherche géographique simple
            $results = $this->geoSearch->searchListingsNearby(
                $request->lat,
                $request->lon,
                $request->radius,
                $filters
            );
        } else {
            return redirect()->route('listings.index')
                ->withErrors(['location' => 'La localisation est requise pour cette recherche']);
        }

        return view('listings.search-results', compact('results'));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create()
    {
        $this->authorize('create', Listing::class);

        $categories = Category::active()->ordered()->get();
        $busStops = BusStop::orderBy('stop_name')->get();

        return view('listings.create', compact('categories', 'busStops'));
    }

    /**
     * Créer une annonce
     */
    public function store(StoreListingRequest $request)
    {
        $this->authorize('create', Listing::class);

        try {
            DB::beginTransaction();

            // Créer l'annonce
            $listing = auth()->user()->listings()->create([
                'bus_stop_id' => $request->bus_stop_id,
                'category_id' => $request->category_id,
                'title' => $request->title,
                'description' => $request->description,
                'price' => $request->price,
                'condition' => $request->condition,
                'locker_code' => $this->generateLockerCode(),
                'locker_number' => $request->locker_number,
                'is_urgent' => $request->boolean('is_urgent'),
                'status' => 'draft',
            ]);

            // Gérer les images
            if ($request->hasFile('images')) {
                $this->imageService->processListingImages($listing, $request->file('images'));
            }

            DB::commit();

            return redirect()->route('listings.show', $listing)
                ->with('success', 'Votre annonce a été créée avec succès ! Vous pouvez maintenant la publier.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()
                ->withErrors(['error' => 'Une erreur est survenue lors de la création de l\'annonce.']);
        }
    }

    /**
     * Afficher une annonce
     */
    public function show(Listing $listing)
    {
        $this->authorize('view', $listing);

        $listing->load([
            'user', 
            'category', 
            'busStop.routes', 
            'images'
        ]);

        // Incrémenter les vues (seulement si ce n'est pas le propriétaire)
        if (!auth()->check() || !$listing->isOwnedBy(auth()->user())) {
            $listing->incrementViews();
        }

        // Récupérer les prochains passages (temps réel)
        $nextDepartures = [];
        try {
            $nextDepartures = $this->gtfsRealtime->getNextDepartures($listing->busStop->stop_id);
        } catch (\Exception $e) {
            // Silent fail - les horaires temps réel sont un bonus
        }

        // Annonces similaires
        $similarListings = Listing::where('id', '!=', $listing->id)
            ->where('category_id', $listing->category_id)
            ->where('status', 'available')
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return view('listings.show', compact('listing', 'nextDepartures', 'similarListings'));
    }

    /**
     * Afficher le formulaire d'édition
     */
    public function edit(Listing $listing)
    {
        $this->authorize('update', $listing);

        $categories = Category::active()->ordered()->get();
        $busStops = BusStop::orderBy('stop_name')->get();

        return view('listings.edit', compact('listing', 'categories', 'busStops'));
    }

    /**
     * Mettre à jour une annonce
     */
    public function update(UpdateListingRequest $request, Listing $listing)
    {
        $this->authorize('update', $listing);

        try {
            DB::beginTransaction();

            // Mettre à jour les données
            $listing->update($request->only([
                'title', 'description', 'price', 'category_id',
                'bus_stop_id', 'condition', 'locker_number', 'is_urgent'
            ]));

            // Supprimer les images demandées
            if ($request->filled('images_to_delete')) {
                $this->imageService->deleteImages($listing, $request->images_to_delete);
            }

            // Ajouter de nouvelles images
            if ($request->hasFile('images')) {
                $this->imageService->processListingImages($listing, $request->file('images'));
            }

            DB::commit();

            return redirect()->route('listings.show', $listing)
                ->with('success', 'Votre annonce a été mise à jour avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()
                ->withErrors(['error' => 'Une erreur est survenue lors de la mise à jour.']);
        }
    }

    /**
     * Publier une annonce
     */
    public function publish(Listing $listing)
    {
        $this->authorize('update', $listing);

        if ($listing->status !== 'draft') {
            return back()->withErrors(['error' => 'Cette annonce est déjà publiée.']);
        }

        if ($listing->images()->count() === 0) {
            return back()->withErrors(['error' => 'Vous devez ajouter au moins une photo avant de publier.']);
        }

        $listing->publish();

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Votre annonce est maintenant en ligne !');
    }

    /**
     * Supprimer une annonce
     */
    public function destroy(Listing $listing)
    {
        $this->authorize('delete', $listing);

        if ($listing->status === 'reserved') {
            return back()->withErrors(['error' => 'Vous ne pouvez pas supprimer une annonce réservée.']);
        }

        $listing->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Votre annonce a été supprimée.');
    }

    /**
     * Réserver une annonce
     */
    public function reserve(Listing $listing)
    {
        $this->authorize('reserve', $listing);

        if (!$listing->reserve(auth()->user())) {
            return back()->withErrors(['error' => 'Cette annonce ne peut plus être réservée.']);
        }

        // Envoyer une notification au vendeur
        $listing->user->notify(new \App\Notifications\ListingReserved($listing, auth()->user()));

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Annonce réservée ! Le vendeur a été notifié. Vous pouvez maintenant voir le code du casier.');
    }

    /**
     * Annuler une réservation
     */
    public function cancelReservation(Listing $listing)
    {
        $this->authorize('cancelReservation', $listing);

        if (!$listing->cancelReservation()) {
            return back()->withErrors(['error' => 'Cette réservation ne peut pas être annulée.']);
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', 'La réservation a été annulée.');
    }

    /**
     * Marquer comme vendu
     */
    public function markAsSold(Listing $listing)
    {
        $this->authorize('markAsSold', $listing);

        if (!$listing->markAsSold()) {
            return back()->withErrors(['error' => 'Cette annonce ne peut pas être marquée comme vendue.']);
        }

        // Notifier l'acheteur
        if ($listing->reservedByUser) {
            $listing->reservedByUser->notify(new \App\Notifications\ListingSold($listing));
        }

        return redirect()->route('dashboard')
            ->with('success', 'Félicitations pour votre vente ! N\'oubliez pas de laisser un avis.');
    }

    /**
     * Générer un code de casier unique
     */
    protected function generateLockerCode(): string
    {
        do {
            $code = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Listing::where('locker_code', $code)->exists());

        return $code;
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
            'distance' => $query, // Déjà trié par distance si recherche géo
            default => $query->orderByDesc('is_featured')
                            ->orderByDesc('is_urgent')
                            ->orderByDesc('created_at'),
        };
    }
}