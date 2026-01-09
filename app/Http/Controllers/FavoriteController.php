<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Ajouter aux favoris
     */
    public function store(Listing $listing)
    {
        if ($listing->user_id === auth()->id()) {
            return back()->withErrors(['error' => 'Vous ne pouvez pas ajouter votre propre annonce aux favoris.']);
        }

        $favorite = auth()->user()->favorites()->firstOrCreate([
            'listing_id' => $listing->id,
        ]);

        if ($favorite->wasRecentlyCreated) {
            $listing->increment('favorites_count');
            
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Ajouté aux favoris',
                    'favorites_count' => $listing->fresh()->favorites_count,
                ]);
            }

            return back()->with('success', 'Annonce ajoutée aux favoris !');
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Déjà dans les favoris',
            ], 409);
        }

        return back()->with('info', 'Cette annonce est déjà dans vos favoris.');
    }

    /**
     * Retirer des favoris
     */
    public function destroy(Listing $listing)
    {
        $favorite = auth()->user()->favorites()
            ->where('listing_id', $listing->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            $listing->decrement('favorites_count');

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Retiré des favoris',
                    'favorites_count' => $listing->fresh()->favorites_count,
                ]);
            }

            return back()->with('success', 'Annonce retirée des favoris.');
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Pas dans les favoris',
            ], 404);
        }

        return back()->with('error', 'Cette annonce n\'est pas dans vos favoris.');
    }

    /**
     * Vérifier si une annonce est dans les favoris (AJAX)
     */
    public function check(Listing $listing)
    {
        $isFavorited = auth()->check() && auth()->user()->hasFavorited($listing);

        return response()->json([
            'is_favorited' => $isFavorited,
            'favorites_count' => $listing->favorites_count,
        ]);
    }
}