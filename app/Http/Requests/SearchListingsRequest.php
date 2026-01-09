<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchListingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0|gte:min_price',
            'condition' => 'nullable|in:new,like_new,good,fair,poor',
            'route_id' => 'nullable|exists:routes,id',
            'bus_stop_id' => 'nullable|exists:bus_stops,id',
            'lat' => 'nullable|numeric|between:-90,90',
            'lon' => 'nullable|numeric|between:-180,180',
            'radius' => 'nullable|numeric|min:1|max:' . config('app.max_search_radius_km', 50),
            'sort' => 'nullable|in:recent,price_asc,price_desc,distance,popular',
            'per_page' => 'nullable|integer|min:10|max:100',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Valeurs par défaut
        $this->merge([
            'radius' => $this->radius ?? config('app.default_search_radius_km', 10),
            'per_page' => $this->per_page ?? 20,
            'sort' => $this->sort ?? 'recent',
        ]);
    }
}