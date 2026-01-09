@extends('layouts.app')

@section('title', 'Toutes les annonces')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Barre de recherche et filtres -->
    <div class="mb-8">
        <form action="{{ route('listings.index') }}" method="GET" class="space-y-4">
            <!-- Recherche principale -->
            <div class="relative">
                <input type="text" name="q" value="{{ request('q') }}" 
                    placeholder="Rechercher une annonce..."
                    class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <svg class="absolute left-4 top-3.5 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Catégorie -->
                <select name="category_id" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes les catégories</option>
                    @foreach(\App\Models\Category::active()->ordered()->get() as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <!-- Arrêt -->
                <select name="bus_stop_id" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les arrêts</option>
                    @foreach(\App\Models\BusStop::withActiveListings()->orderBy('stop_name')->get() as $stop)
                        <option value="{{ $stop->id }}" {{ request('bus_stop_id') == $stop->id ? 'selected' : '' }}>
                            {{ $stop->stop_name }} ({{ $stop->listings_count }})
                        </option>
                    @endforeach
                </select>

                <!-- Prix min -->
                <input type="number" name="min_price" value="{{ request('min_price') }}" 
                    placeholder="Prix min (€)"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">

                <!-- Prix max -->
                <input type="number" name="max_price" value="{{ request('max_price') }}" 
                    placeholder="Prix max (€)"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Boutons -->
            <div class="flex justify-between items-center">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    Rechercher
                </button>
                @if(request()->hasAny(['q', 'category_id', 'bus_stop_id', 'min_price', 'max_price']))
                    <a href="{{ route('listings.index') }}" class="text-gray-600 hover:text-gray-900">
                        Réinitialiser les filtres
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Résultats -->
    <div class="mb-4 flex justify-between items-center">
        <p class="text-gray-600">
            {{ $listings->total() }} annonce{{ $listings->total() > 1 ? 's' : '' }} trouvée{{ $listings->total() > 1 ? 's' : '' }}
        </p>
        <select name="sort" onchange="location.href=this.value" class="px-4 py-2 border border-gray-300 rounded-lg text-sm">
            <option value="{{ route('listings.index', array_merge(request()->except('sort'), ['sort' => 'recent'])) }}">Plus récentes</option>
            <option value="{{ route('listings.index', array_merge(request()->except('sort'), ['sort' => 'price_asc'])) }}">Prix croissant</option>
            <option value="{{ route('listings.index', array_merge(request()->except('sort'), ['sort' => 'price_desc'])) }}">Prix décroissant</option>
            <option value="{{ route('listings.index', array_merge(request()->except('sort'), ['sort' => 'popular'])) }}">Populaires</option>
        </select>
    </div>

    <!-- Grille d'annonces -->
    @if($listings->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($listings as $listing)
                @include('listings.partials.card', ['listing' => $listing])
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $listings->links() }}
        </div>
    @else
        <div class="text-center py-12">
            <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Aucune annonce trouvée</h3>
            <p class="text-gray-600 mb-4">Essayez de modifier vos critères de recherche</p>
            <a href="{{ route('listings.index') }}" class="text-blue-600 hover:text-blue-700 font-medium">
                Voir toutes les annonces
            </a>
        </div>
    @endif
</div>
@endsection

{{-- resources/views/listings/partials/card.blade.php --}}
<div class="bg-white rounded-lg shadow-sm hover:shadow-md transition-shadow overflow-hidden">
    <div class="relative">
        <a href="{{ route('listings.show', $listing) }}">
            <img src="{{ $listing->primary_image_url ?? 'https://via.placeholder.com/400x300?text=Pas+d\'image' }}" 
                alt="{{ $listing->title }}"
                class="w-full h-48 object-cover">
        </a>

        @if($listing->is_urgent)
            <span class="absolute top-2 left-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">
                URGENT
            </span>
        @endif

        @if($listing->is_featured)
            <span class="absolute top-2 right-2 bg-yellow-500 text-white text-xs font-bold px-2 py-1 rounded">
                ⭐ En vedette
            </span>
        @endif

        @auth
            <button onclick="toggleFavorite({{ $listing->id }})" 
                class="absolute bottom-2 right-2 p-2 bg-white rounded-full shadow-lg hover:scale-110 transition-transform">
                <svg class="w-5 h-5 favorite-icon" data-listing-id="{{ $listing->id }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
            </button>
        @endauth
    </div>

    <div class="p-4">
        <div class="flex items-start justify-between mb-2">
            <h3 class="text-lg font-semibold text-gray-900 flex-1 line-clamp-1">
                <a href="{{ route('listings.show', $listing) }}" class="hover:text-blue-600">
                    {{ $listing->title }}
                </a>
            </h3>
            <span class="text-xl font-bold text-blue-600 ml-2">{{ format_price($listing->price) }}</span>
        </div>

        <p class="text-sm text-gray-600 mb-3 line-clamp-2">{{ $listing->description }}</p>

        <div class="flex items-center space-x-2 mb-3">
            <span class="text-xs px-2 py-1 rounded-full text-white" style="background-color: {{ $listing->category->color }}">
                {{ $listing->category->name }}
            </span>
            <span class="text-xs px-2 py-1 bg-gray-100 text-gray-700 rounded-full">
                {{ condition_label($listing->condition) }}
            </span>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-gray-200">
            <div class="flex items-center space-x-1 text-sm text-gray-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{{ $listing->busStop->stop_name }}</span>
            </div>
            <div class="flex items-center space-x-1">
                @foreach($listing->busStop->routes->take(3) as $route)
                    <span class="px-2 py-0.5 text-xs font-semibold rounded" 
                        style="background-color: {{ route_badge_color($route->route_color) }}; color: white;">
                        {{ $route->route_short_name }}
                    </span>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-200">
            <div class="flex items-center space-x-1 text-sm text-gray-600">
                <svg class="w-4 h-4 fill-yellow-400 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                </svg>
                <span>{{ $listing->user->rating_display }}</span>
                <span class="text-gray-400">• {{ $listing->user->name }}</span>
            </div>
            <div class="flex items-center space-x-3 text-xs text-gray-500">
                <span class="flex items-center space-x-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <span>{{ $listing->favorites_count }}</span>
                </span>
                <span>{{ $listing->views_count }} vues</span>
            </div>
        </div>

        <a href="{{ route('listings.show', $listing) }}" 
            class="block w-full mt-3 bg-blue-600 hover:bg-blue-700 text-white text-center font-medium py-2 rounded-lg transition-colors">
            Voir l'annonce
        </a>
    </div>
</div>

@push('scripts')
<script>
function toggleFavorite(listingId) {
    fetch(`/listings/${listingId}/favorite`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        const icon = document.querySelector(`.favorite-icon[data-listing-id="${listingId}"]`);
        if (data.success) {
            icon.classList.toggle('fill-red-500');
            icon.classList.toggle('text-red-500');
        }
    });
}
</script>
@endpush