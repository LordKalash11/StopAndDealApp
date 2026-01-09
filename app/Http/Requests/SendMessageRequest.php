<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');
        $user = auth()->user();
        
        // Ne peut pas envoyer de message à soi-même
        if ($listing->user_id === $user->id) {
            return false;
        }
        
        // Ne peut pas envoyer si banni
        return !$user->is_banned;
    }

    public function rules(): array
    {
        return [
            'content' => 'required|string|min:1|max:1000',
            'type' => 'nullable|in:text,offer',
            'offer_amount' => 'required_if:type,offer|nullable|numeric|min:0|max:99999.99',
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'Le message ne peut pas être vide',
            'content.max' => 'Le message ne peut pas dépasser 1000 caractères',
            'offer_amount.required_if' => 'Le montant de l\'offre est requis',
        ];
    }
}