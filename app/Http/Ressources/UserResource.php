<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => $this->avatar_url,
            'rating' => $this->rating,
            'total_sales' => $this->total_sales,
            'member_since' => $this->member_since,
            
            // Informations privées (seulement pour l'utilisateur authentifié)
            'email' => $this->when(
                $request->user() && $request->user()->id === $this->id,
                $this->email
            ),
            'phone' => $this->when(
                $request->user() && $request->user()->id === $this->id,
                $this->phone
            ),
        ];
    }
}