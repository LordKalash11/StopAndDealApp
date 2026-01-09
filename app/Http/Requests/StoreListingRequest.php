<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->canPostListing();
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|min:5|max:255',
            'description' => 'required|string|min:20|max:2000',
            'price' => 'required|numeric|min:0|max:99999.99',
            'category_id' => 'required|exists:categories,id',
            'bus_stop_id' => 'required|exists:bus_stops,id',
            'condition' => 'required|in:new,like_new,good,fair,poor',
            'locker_number' => 'nullable|string|max:10',
            'is_urgent' => 'boolean',
            'images' => 'required|array|min:1|max:' . config('app.max_listing_images', 5),
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:' . config('app.image_max_size_kb', 5120),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est obligatoire',
            'title.min' => 'Le titre doit contenir au moins 5 caractères',
            'description.required' => 'La description est obligatoire',
            'description.min' => 'La description doit contenir au moins 20 caractères',
            'price.required' => 'Le prix est obligatoire',
            'price.numeric' => 'Le prix doit être un nombre',
            'price.min' => 'Le prix ne peut pas être négatif',
            'category_id.required' => 'La catégorie est obligatoire',
            'category_id.exists' => 'Cette catégorie n\'existe pas',
            'bus_stop_id.required' => 'L\'arrêt de retrait est obligatoire',
            'bus_stop_id.exists' => 'Cet arrêt n\'existe pas',
            'images.required' => 'Au moins une photo est requise',
            'images.max' => 'Vous pouvez ajouter maximum :max photos',
            'images.*.image' => 'Le fichier doit être une image',
            'images.*.max' => 'Chaque image ne peut pas dépasser :max Ko',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_urgent' => $this->boolean('is_urgent'),
        ]);
    }
}