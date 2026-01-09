<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');
        $user = auth()->user();
        
        // Seulement si la transaction est terminée
        if ($listing->status !== 'sold') {
            return false;
        }
        
        // Soit l'acheteur soit le vendeur
        return $listing->reserved_by === $user->id || $listing->user_id === $user->id;
    }

    public function rules(): array
    {
        return [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
            'role' => 'required|in:buyer,seller',
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'La note est obligatoire',
            'rating.between' => 'La note doit être entre 1 et 5',
            'comment.max' => 'Le commentaire ne peut pas dépasser 500 caractères',
        ];
    }
}