<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'type' => $this->type,
            'offer_amount' => $this->when($this->type === 'offer', $this->offer_amount),
            'is_read' => $this->is_read,
            'created_at' => $this->created_at->toIso8601String(),
            'sender' => new UserResource($this->whenLoaded('sender')),
            'recipient' => new UserResource($this->whenLoaded('recipient')),
            'listing' => new ListingResource($this->whenLoaded('listing')),
        ];
    }
}