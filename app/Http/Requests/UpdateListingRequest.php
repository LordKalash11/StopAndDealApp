<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');
        return auth()->check() && $listing->canBeEditedBy(auth()->user());
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|required|string|min:5|max:255',
            'description' => 'sometimes|required|string|min:20|max:2000',
            'price' => 'sometimes|required|numeric|min:0|max:99999.99',
            'category_id' => 'sometimes|required|exists:categories,id',
            'bus_stop_id' => 'sometimes|required|exists:bus_stops,id',
            'condition' => 'sometimes|required|in:new,like_new,good,fair,poor',
            'locker_number' => 'nullable|string|max:10',
            'is_urgent' => 'boolean',
            'images' => 'nullable|array|max:' . config('app.max_listing_images', 5),
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:' . config('app.image_max_size_kb', 5120),
            'images_to_delete' => 'nullable|array',
            'images_to_delete.*' => 'exists:listing_images,id',
        ];
    }
}