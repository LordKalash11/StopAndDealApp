<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Tableau de bord utilisateur
     */
    public function index()
    {
        $user = auth()->user();

        // Statistiques
        $stats = $this->getUserStats($user);

        // Mes annonces actives
        $activeListings = $user->activeListings()
            ->with(['busStop', 'primaryImage', 'category'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Annonces réservées (en tant que vendeur)
        $reservedListings = $user->listings()
            ->where('status', 'reserved')
            ->with(['busStop', 'primaryImage', 'reservedByUser'])
            ->orderByDesc('reserved_at')
            ->get();

        // Mes réservations (en tant qu'acheteur)
        $myReservations = Listing::where('reserved_by', $user->id)
            ->where('status', 'reserved')
            ->with(['busStop', 'primaryImage', 'user'])
            ->orderByDesc('reserved_at')
            ->get();

        // Messages non lus
        $unreadCount = $user->unreadMessagesCount();

        // Favoris
        $favoritesCount = $user->favorites()->count();

        return view('dashboard.index', compact(
            'stats',
            'activeListings',
            'reservedListings',
            'myReservations',
            'unreadCount',
            'favoritesCount'
        ));
    }

    /**
     * Mes annonces
     */
    public function myListings(Request $request)
    {
        $user = auth()->user();
        $status = $request->get('status', 'all');

        $query = $user->listings()
            ->with(['busStop', 'primaryImage', 'category']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $listings = $query->orderByDesc('created_at')
            ->paginate(20);

        return view('dashboard.listings', compact('listings', 'status'));
    }

    /**
     * Mes achats
     */
    public function myPurchases()
    {
        $user = auth()->user();

        // Réservations en cours
        $reserved = Listing::where('reserved_by', $user->id)
            ->where('status', 'reserved')
            ->with(['busStop', 'primaryImage', 'user'])
            ->orderByDesc('reserved_at')
            ->get();

        // Achats terminés
        $purchased = Listing::where('reserved_by', $user->id)
            ->where('status', 'sold')
            ->with(['busStop', 'primaryImage', 'user'])
            ->orderByDesc('sold_at')
            ->paginate(20);

        return view('dashboard.purchases', compact('reserved', 'purchased'));
    }

    /**
     * Mes favoris
     */
    public function favorites()
    {
        $user = auth()->user();

        $favorites = $user->favorites()
            ->with(['listing.busStop', 'listing.primaryImage', 'listing.user', 'listing.category'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('dashboard.favorites', compact('favorites'));
    }

    /**
     * Statistiques utilisateur
     */
    protected function getUserStats($user): array
    {
        return DB::select("
            WITH user_stats AS (
                SELECT
                    COUNT(CASE WHEN status = 'available' THEN 1 END) as active_listings,
                    COUNT(CASE WHEN status = 'reserved' THEN 1 END) as reserved_listings,
                    COUNT(CASE WHEN status = 'sold' THEN 1 END) as sold_listings,
                    SUM(CASE WHEN status = 'sold' THEN price ELSE 0 END) as total_revenue,
                    AVG(CASE WHEN status = 'sold' THEN price END) as avg_sale_price,
                    SUM(views_count) as total_views,
                    SUM(favorites_count) as total_favorites
                FROM listings
                WHERE user_id = ? AND deleted_at IS NULL
            ),
            buyer_stats AS (
                SELECT
                    COUNT(*) as purchases_count,
                    SUM(price) as total_spent
                FROM listings
                WHERE reserved_by = ? AND status = 'sold' AND deleted_at IS NULL
            )
            SELECT 
                us.*,
                bs.purchases_count,
                bs.total_spent
            FROM user_stats us, buyer_stats bs
        ", [$user->id, $user->id])[0] ?? (object)[
            'active_listings' => 0,
            'reserved_listings' => 0,
            'sold_listings' => 0,
            'total_revenue' => 0,
            'avg_sale_price' => 0,
            'total_views' => 0,
            'total_favorites' => 0,
            'purchases_count' => 0,
            'total_spent' => 0,
        ];
    }
}