<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'price_formatted' => $this->price_formatted,
            'condition' => $this->condition,
            'status' => $this->status,
            'is_urgent' => $this->is_urgent,
            'is_featured' => $this->is_featured,
            'views_count' => $this->views_count,
            'favorites_count' => $this->favorites_count,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'days_online' => $this->days_online,
            
            // Relations
            'user' => new UserResource($this->whenLoaded('user')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'bus_stop' => new BusStopResource($this->whenLoaded('busStop')),
            'images' => ListingImageResource::collection($this->whenLoaded('images')),
            'primary_image' => new ListingImageResource($this->whenLoaded('primaryImage')),
            
            // Informations conditionnelles
            'locker_code' => $this->when(
                $request->user() && $this->userCanSeeLockerCode($request->user()),
                $this->locker_code
            ),
            'locker_number' => $this->locker_number,
            
            // Liens
            'links' => [
                'self' => route('api.listings.show', $this->id),
                'web' => route('listings.show', $this->id),
            ],
        ];
    }
}