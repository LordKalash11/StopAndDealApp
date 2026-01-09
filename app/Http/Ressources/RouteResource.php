<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'route_id' => $this->route_id,
            'short_name' => $this->route_short_name,
            'long_name' => $this->route_long_name,
            'type' => $this->route_type,
            'type_label' => $this->getTypeLabel(),
            'color' => $this->route_color ? '#' . $this->route_color : null,
            'text_color' => $this->route_text_color ? '#' . $this->route_text_color : null,
            'is_active' => $this->is_active,
        ];
    }

    protected function getTypeLabel(): string
    {
        return match($this->route_type) {
            '0' => 'Tramway',
            '1' => 'Métro',
            '2' => 'Train',
            '3' => 'Bus',
            '4' => 'Ferry',
            '5' => 'Téléphérique',
            '6' => 'Gondole',
            '7' => 'Funiculaire',
            default => 'Autre',
        };
    }
}
