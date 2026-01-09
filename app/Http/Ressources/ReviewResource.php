<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'role' => $this->role,
            'created_at' => $this->created_at->toIso8601String(),
            'reviewer' => new UserResource($this->whenLoaded('reviewer')),
            'listing' => new ListingResource($this->whenLoaded('listing')),
        ];
    }
}