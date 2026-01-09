<?php

namespace App\Services;

use App\Models\User;
use App\Models\Listing;
use App\Notifications\ListingReserved;
use App\Notifications\ListingSold;
use App\Notifications\NewMessage;
use App\Notifications\SavedSearchAlert;

class NotificationService
{
    /**
     * Notifier le vendeur d'une réservation
     */
    public function notifyListingReserved(Listing $listing, User $buyer): void
    {
        $listing->user->notify(new ListingReserved($listing, $buyer));
    }

    /**
     * Notifier l'acheteur d'une vente finalisée
     */
    public function notifyListingSold(Listing $listing): void
    {
        if ($listing->reservedByUser) {
            $listing->reservedByUser->notify(new ListingSold($listing));
        }
    }

    /**
     * Notifier d'un nouveau message
     */
    public function notifyNewMessage($message): void
    {
        $message->recipient->notify(new NewMessage($message));
    }

    /**
     * Notifier les utilisateurs avec recherches sauvegardées
     */
    public function notifySavedSearches(Listing $listing): void
    {
        // Récupérer les recherches sauvegardées qui correspondent
        $savedSearches = \App\Models\SavedSearch::where('is_active', true)
            ->where('email_alerts', true)
            ->get();

        foreach ($savedSearches as $search) {
            if ($this->listingMatchesSearch($listing, $search->filters)) {
                $search->user->notify(new SavedSearchAlert($listing, $search));
                $search->increment('new_results_count');
            }
        }
    }

    /**
     * Vérifier si une annonce correspond aux critères de recherche
     */
    protected function listingMatchesSearch(Listing $listing, array $filters): bool
    {
        if (isset($filters['category_id']) && $listing->category_id != $filters['category_id']) {
            return false;
        }

        if (isset($filters['min_price']) && $listing->price < $filters['min_price']) {
            return false;
        }

        if (isset($filters['max_price']) && $listing->price > $filters['max_price']) {
            return false;
        }

        if (isset($filters['bus_stop_id']) && $listing->bus_stop_id != $filters['bus_stop_id']) {
            return false;
        }

        return true;
    }
}
