<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /**
     * Voir une annonce
     */
    public function view(?User $user, Listing $listing): bool
    {
        // Tout le monde peut voir les annonces publiées
        if ($listing->status !== 'draft') {
            return true;
        }
        
        // Seul le propriétaire peut voir les brouillons
        return $user && $listing->user_id === $user->id;
    }

    /**
     * Créer une annonce
     */
    public function create(User $user): bool
    {
        return !$user->is_banned && $user->canPostListing();
    }

    /**
     * Modifier une annonce
     */
    public function update(User $user, Listing $listing): bool
    {
        return $listing->canBeEditedBy($user);
    }

    /**
     * Supprimer une annonce
     */
    public function delete(User $user, Listing $listing): bool
    {
        // Propriétaire ou admin
        return $listing->user_id === $user->id || $user->is_admin;
    }

    /**
     * Voir le code du casier
     */
    public function viewLockerCode(User $user, Listing $listing): bool
    {
        return $listing->userCanSeeLockerCode($user);
    }

    /**
     * Réserver une annonce
     */
    public function reserve(User $user, Listing $listing): bool
    {
        return $listing->canBeReservedBy($user);
    }

    /**
     * Annuler une réservation
     */
    public function cancelReservation(User $user, Listing $listing): bool
    {
        // Soit le réservant, soit le vendeur
        return ($listing->status === 'reserved' && $listing->reserved_by === $user->id)
            || $listing->user_id === $user->id;
    }

    /**
     * Marquer comme vendu
     */
    public function markAsSold(User $user, Listing $listing): bool
    {
        // Seul le vendeur
        return $listing->status === 'reserved' && $listing->user_id === $user->id;
    }

    /**
     * Contacter le vendeur
     */
    public function contact(User $user, Listing $listing): bool
    {
        return !$user->is_banned 
            && $listing->user_id !== $user->id 
            && $listing->status === 'available';
    }
}