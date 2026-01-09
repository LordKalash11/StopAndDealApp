<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusStopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'stop_id' => $this->stop_id,
            'stop_code' => $this->stop_code,
            'stop_name' => $this->stop_name,
            'coordinates' => [
                'lat' => (float) $this->stop_lat,
                'lon' => (float) $this->stop_lon,
            ],
            'listings_count' => $this->listings_count,
            'routes' => RouteResource::collection($this->whenLoaded('routes')),
            'distance_meters' => $this->when(
                isset($this->distance_meters),
                $this->distance_meters
            ),
        ];
    }
}