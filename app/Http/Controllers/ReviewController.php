<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Review;
use App\Http\Requests\StoreReviewRequest;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Afficher le formulaire d'avis
     */
    public function create(Listing $listing)
    {
        $this->authorize('view', $listing);

        $user = auth()->user();

        // Vérifier si l'utilisateur peut laisser un avis
        if ($listing->status !== 'sold') {
            return redirect()->route('listings.show', $listing)
                ->withErrors(['error' => 'Vous ne pouvez laisser un avis que pour une transaction terminée.']);
        }

        // Déterminer le rôle
        $isBuyer = $listing->reserved_by === $user->id;
        $isSeller = $listing->user_id === $user->id;

        if (!$isBuyer && !$isSeller) {
            abort(403);
        }

        // Vérifier si l'avis existe déjà
        $existingReview = Review::where('listing_id', $listing->id)
            ->where('reviewer_id', $user->id)
            ->first();

        if ($existingReview) {
            return redirect()->route('listings.show', $listing)
                ->with('info', 'Vous avez déjà laissé un avis pour cette transaction.');
        }

        $role = $isBuyer ? 'buyer' : 'seller';
        $reviewedUser = $isBuyer ? $listing->user : $listing->reservedByUser;

        return view('reviews.create', compact('listing', 'role', 'reviewedUser'));
    }

    /**
     * Enregistrer un avis
     */
    public function store(StoreReviewRequest $request, Listing $listing)
    {
        $user = auth()->user();

        // Déterminer qui est évalué
        $reviewedId = $request->role === 'buyer' 
            ? $listing->user_id 
            : $listing->reserved_by;

        $review = Review::create([
            'listing_id' => $listing->id,
            'reviewer_id' => $user->id,
            'reviewed_id' => $reviewedId,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'role' => $request->role,
            'published_at' => now(),
        ]);

        // Mettre à jour le rating de l'utilisateur évalué
        $reviewedUser = \App\Models\User::find($reviewedId);
        $reviewedUser->updateRating();

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Merci pour votre avis !');
    }

    /**
     * Afficher les avis d'un utilisateur
     */
    public function userReviews(\App\Models\User $user)
    {
        $reviews = $user->reviewsReceived()
            ->whereNotNull('published_at')
            ->with(['reviewer', 'listing'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('reviews.user', compact('user', 'reviews'));
    }
}