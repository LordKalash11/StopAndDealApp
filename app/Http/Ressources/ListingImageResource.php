<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => asset('storage/' . $this->path),
            'order' => $this->order,
            'is_primary' => $this->is_primary,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}