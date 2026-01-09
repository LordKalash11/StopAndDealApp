@extends('layouts.app')

@section('title', 'Déposer une annonce')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-lg shadow-sm p-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">Déposer une annonce</h1>

        <form action="{{ route('listings.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Informations de base --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Informations de base</h2>

                <div class="space-y-4">
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                            Titre de l'annonce *
                        </label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            placeholder="Ex: Manuel de mathématiques L1">
                        @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Catégorie *
                            </label>
                            <select name="category_id" id="category_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="">Sélectionnez une catégorie</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="condition" class="block text-sm font-medium text-gray-700 mb-1">
                                État *
                            </label>
                            <select name="condition" id="condition" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="new" {{ old('condition') == 'new' ? 'selected' : '' }}>Neuf</option>
                                <option value="like_new" {{ old('condition') == 'like_new' ? 'selected' : '' }}>Comme neuf</option>
                                <option value="good" {{ old('condition') == 'good' ? 'selected' : '' }}>Bon état</option>
                                <option value="fair" {{ old('condition') == 'fair' ? 'selected' : '' }}>État correct</option>
                                <option value="poor" {{ old('condition') == 'poor' ? 'selected' : '' }}>Usé</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                            Description *
                        </label>
                        <textarea name="description" id="description" rows="5" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            placeholder="Décrivez votre article en détail...">{{ old('description') }}</textarea>
                        <p class="mt-1 text-sm text-gray-500">Minimum 20 caractères</p>
                    </div>

                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-700 mb-1">
                            Prix (€) *
                        </label>
                        <input type="number" name="price" id="price" value="{{ old('price') }}" step="0.01" min="0" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            placeholder="0.00">
                    </div>
                </div>
            </div>

            {{-- Point de retrait --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Point de retrait</h2>

                <div class="space-y-4">
                    <div>
                        <label for="bus_stop_search" class="block text-sm font-medium text-gray-700 mb-1">
                            Rechercher un arrêt *
                        </label>
                        <input type="text" id="bus_stop_search" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            placeholder="Commencez à taper le nom de l'arrêt...">
                        <input type="hidden" name="bus_stop_id" id="bus_stop_id" value="{{ old('bus_stop_id') }}">
                        <div id="stops_suggestions" class="mt-2 space-y-1"></div>
                    </div>

                    <div id="selected_stop" class="hidden">
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <p class="text-sm text-blue-800 mb-1">Arrêt sélectionné</p>
                            <p class="text-lg font-bold text-blue-900" id="stop_name"></p>
                            <div id="stop_routes" class="flex flex-wrap gap-2 mt-2"></div>
                        </div>
                    </div>

                    <div id="stop_map" class="h-64 rounded-lg border border-gray-200 hidden"></div>
                </div>
            </div>

            {{-- Photos --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Photos</h2>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Ajoutez jusqu'à 5 photos
                    </label>
                    <div class="flex items-center justify-center w-full">
                        <label for="images" class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <svg class="w-10 h-10 mb-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Cliquez pour télécharger</span> ou glissez-déposez</p>
                                <p class="text-xs text-gray-500">PNG, JPG (MAX. 5MB par image)</p>
                            </div>
                            <input id="images" name="images[]" type="file" class="hidden" multiple accept="image/*" />
                        </label>
                    </div>
                    <div id="image_preview" class="grid grid-cols-5 gap-2 mt-4"></div>
                </div>
            </div>

            {{-- Options --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Options</h2>

                <div class="space-y-3">
                    <label class="flex items-start">
                        <input type="checkbox" name="is_urgent" value="1" {{ old('is_urgent') ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">Annonce urgente</span>
                            <span class="block text-xs text-gray-500">Votre annonce sera mise en avant avec un badge "URGENT"</span>
                        </span>
                    </label>

                    <label class="flex items-start">
                        <input type="checkbox" name="accept_exchange" value="1" {{ old('accept_exchange') ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">J'accepte les échanges</span>
                            <span class="block text-xs text-gray-500">Les acheteurs pourront proposer des échanges d'objets</span>
                        </span>
                    </label>

                    <label class="flex items-start">
                        <input type="checkbox" name="negotiable" value="1" {{ old('negotiable') ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">Prix négociable</span>
                            <span class="block text-xs text-gray-500">Indiquer que vous êtes ouvert à la négociation</span>
                        </span>
                    </label>
                </div>
            </div>

            {{-- Tags --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Mots-clés (optionnel)</h2>
                <div>
                    <label for="tags" class="block text-sm font-medium text-gray-700 mb-1">
                        Ajoutez des mots-clés pour améliorer la visibilité
                    </label>
                    <input type="text" name="tags" id="tags" value="{{ old('tags') }}"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                        placeholder="Ex: mathématiques, L1, université, manuel">
                    <p class="mt-1 text-sm text-gray-500">Séparez les mots-clés par des virgules</p>
                </div>
            </div>

            {{-- Conditions générales --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <label class="flex items-start">
                    <input type="checkbox" name="accept_terms" required
                        class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <span class="ml-3 text-sm text-gray-700">
                        J'accepte les <a href="#" class="text-blue-600 hover:text-blue-700 font-medium">conditions d'utilisation</a> 
                        et la <a href="#" class="text-blue-600 hover:text-blue-700 font-medium">politique de confidentialité</a> 
                        de Stop & Deal *
                    </span>
                </label>
            </div>

            {{-- Boutons d'action --}}
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="{{ route('listings.index') }}" 
                    class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium">
                    Annuler
                </a>
                <button type="submit" 
                    class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                    Publier l'annonce
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Recherche d'arrêts avec autocomplétion
let stopMap = null;
let stopMarker = null;

document.getElementById('bus_stop_search').addEventListener('input', function(e) {
    const query = e.target.value;
    
    if (query.length < 2) {
        document.getElementById('stops_suggestions').innerHTML = '';
        return;
    }

    fetch(`/api/bus-stops/search?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            const suggestionsDiv = document.getElementById('stops_suggestions');
            suggestionsDiv.innerHTML = '';

            data.stops.forEach(stop => {
                const div = document.createElement('div');
                div.className = 'p-3 bg-white border border-gray-200 rounded-lg hover:bg-blue-50 cursor-pointer';
                div.innerHTML = `
                    <p class="font-medium text-gray-900">${stop.stop_name}</p>
                    <div class="flex flex-wrap gap-1 mt-1">
                        ${stop.routes.map(route => `
                            <span class="px-2 py-0.5 text-xs font-semibold rounded text-white" 
                                style="background-color: #${route.route_color}">
                                ${route.route_short_name}
                            </span>
                        `).join('')}
                    </div>
                `;
                div.onclick = () => selectStop(stop);
                suggestionsDiv.appendChild(div);
            });
        });
});

function selectStop(stop) {
    document.getElementById('bus_stop_id').value = stop.id;
    document.getElementById('bus_stop_search').value = stop.stop_name;
    document.getElementById('stops_suggestions').innerHTML = '';
    
    // Afficher l'arrêt sélectionné
    document.getElementById('selected_stop').classList.remove('hidden');
    document.getElementById('stop_name').textContent = stop.stop_name;
    
    const routesDiv = document.getElementById('stop_routes');
    routesDiv.innerHTML = stop.routes.map(route => `
        <span class="px-2 py-1 text-xs font-semibold rounded text-white" 
            style="background-color: #${route.route_color}">
            ${route.route_short_name} - ${route.route_long_name}
        </span>
    `).join('');

    // Afficher la carte
    const mapDiv = document.getElementById('stop_map');
    mapDiv.classList.remove('hidden');

    if (!stopMap) {
        stopMap = L.map('stop_map').setView([stop.stop_lat, stop.stop_lon], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(stopMap);
        stopMarker = L.marker([stop.stop_lat, stop.stop_lon]).addTo(stopMap);
    } else {
        stopMap.setView([stop.stop_lat, stop.stop_lon], 15);
        stopMarker.setLatLng([stop.stop_lat, stop.stop_lon]);
    }
    
    stopMarker.bindPopup(`<b>${stop.stop_name}</b>`).openPopup();
}

// Prévisualisation des images
document.getElementById('images').addEventListener('change', function(e) {
    const previewDiv = document.getElementById('image_preview');
    previewDiv.innerHTML = '';
    
    const files = Array.from(e.target.files).slice(0, 5); // Max 5 images
    
    files.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'relative';
            div.innerHTML = `
                <img src="${e.target.result}" class="w-full h-24 object-cover rounded-lg">
                <button type="button" onclick="removeImage(${index})" 
                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 hover:bg-red-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                ${index === 0 ? '<span class="absolute bottom-1 left-1 bg-blue-500 text-white text-xs px-2 py-1 rounded">Principal</span>' : ''}
            `;
            previewDiv.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
});

function removeImage(index) {
    const input = document.getElementById('images');
    const dt = new DataTransfer();
    const files = Array.from(input.files);
    
    files.forEach((file, i) => {
        if (i !== index) dt.items.add(file);
    });
    
    input.files = dt.files;
    
    // Rafraîchir la prévisualisation
    const event = new Event('change');
    input.dispatchEvent(event);
}

// Validation du formulaire
document.querySelector('form').addEventListener('submit', function(e) {
    const busStopId = document.getElementById('bus_stop_id').value;
    
    if (!busStopId) {
        e.preventDefault();
        alert('Veuillez sélectionner un arrêt de bus/tram');
        document.getElementById('bus_stop_search').focus();
        return false;
    }
    
    const description = document.getElementById('description').value;
    if (description.length < 20) {
        e.preventDefault();
        alert('La description doit contenir au moins 20 caractères');
        document.getElementById('description').focus();
        return false;
    }
});
</script>
@endpush
@endsection

{{-- ==========================================
    FORMULAIRE D'ÉDITION D'ANNONCE
    ========================================== --}}

{{-- resources/views/listings/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier l\'annonce')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-lg shadow-sm p-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Modifier l'annonce</h1>
            <span class="text-sm text-gray-500">Référence: #{{ $listing->reference }}</span>
        </div>

        <form action="{{ route('listings.update', $listing) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Informations de base --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Informations de base</h2>

                <div class="space-y-4">
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                            Titre de l'annonce *
                        </label>
                        <input type="text" name="title" id="title" value="{{ old('title', $listing->title) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Catégorie *
                            </label>
                            <select name="category_id" id="category_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" 
                                        {{ old('category_id', $listing->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="condition" class="block text-sm font-medium text-gray-700 mb-1">
                                État *
                            </label>
                            <select name="condition" id="condition" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="new" {{ old('condition', $listing->condition) == 'new' ? 'selected' : '' }}>Neuf</option>
                                <option value="like_new" {{ old('condition', $listing->condition) == 'like_new' ? 'selected' : '' }}>Comme neuf</option>
                                <option value="good" {{ old('condition', $listing->condition) == 'good' ? 'selected' : '' }}>Bon état</option>
                                <option value="fair" {{ old('condition', $listing->condition) == 'fair' ? 'selected' : '' }}>État correct</option>
                                <option value="poor" {{ old('condition', $listing->condition) == 'poor' ? 'selected' : '' }}>Usé</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                            Description *
                        </label>
                        <textarea name="description" id="description" rows="5" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">{{ old('description', $listing->description) }}</textarea>
                    </div>

                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-700 mb-1">
                            Prix (€) *
                        </label>
                        <input type="number" name="price" id="price" value="{{ old('price', $listing->price) }}" 
                            step="0.01" min="0" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            {{-- Point de retrait --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Point de retrait</h2>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <p class="text-sm text-blue-800 mb-1">Arrêt actuel</p>
                    <p class="text-lg font-bold text-blue-900">{{ $listing->busStop->stop_name }}</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach($listing->busStop->routes as $route)
                            <span class="px-2 py-1 text-xs font-semibold rounded text-white" 
                                style="background-color: #{{ $route->route_color }}">
                                {{ $route->route_short_name }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="bus_stop_search" class="block text-sm font-medium text-gray-700 mb-1">
                            Changer d'arrêt (optionnel)
                        </label>
                        <input type="text" id="bus_stop_search" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            placeholder="Commencez à taper pour changer...">
                        <input type="hidden" name="bus_stop_id" id="bus_stop_id" value="{{ $listing->bus_stop_id }}">
                        <div id="stops_suggestions" class="mt-2 space-y-1"></div>
                    </div>

                    <div id="selected_stop" class="hidden">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <p class="text-sm text-green-800 mb-1">Nouvel arrêt sélectionné</p>
                            <p class="text-lg font-bold text-green-900" id="stop_name"></p>
                            <div id="stop_routes" class="flex flex-wrap gap-2 mt-2"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Photos existantes --}}
            @if($listing->images->count() > 0)
                <div class="bg-gray-50 rounded-lg p-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Photos actuelles</h2>
                    
                    <div class="grid grid-cols-5 gap-4">
                        @foreach($listing->images as $image)
                            <div class="relative group">
                                <img src="{{ asset('storage/' . $image->path) }}" 
                                    alt="Image {{ $loop->iteration }}"
                                    class="w-full h-24 object-cover rounded-lg">
                                @if($image->is_primary)
                                    <span class="absolute bottom-1 left-1 bg-blue-500 text-white text-xs px-2 py-1 rounded">
                                        Principal
                                    </span>
                                @endif
                                <label class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <input type="checkbox" name="delete_images[]" value="{{ $image->id }}"
                                        class="w-5 h-5 text-red-600 border-gray-300 rounded focus:ring-red-500">
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-sm text-gray-500">Cochez les images à supprimer</p>
                </div>
            @endif

            {{-- Ajouter de nouvelles photos --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Ajouter de nouvelles photos</h2>

                <div>
                    <div class="flex items-center justify-center w-full">
                        <label for="images" class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <svg class="w-10 h-10 mb-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Cliquez pour ajouter</span></p>
                                <p class="text-xs text-gray-500">PNG, JPG (MAX. 5MB)</p>
                            </div>
                            <input id="images" name="images[]" type="file" class="hidden" multiple accept="image/*" />
                        </label>
                    </div>
                    <div id="image_preview" class="grid grid-cols-5 gap-2 mt-4"></div>
                </div>
            </div>

            {{-- Options --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Options</h2>

                <div class="space-y-3">
                    <label class="flex items-start">
                        <input type="checkbox" name="is_urgent" value="1" 
                            {{ old('is_urgent', $listing->is_urgent) ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">Annonce urgente</span>
                            <span class="block text-xs text-gray-500">Badge "URGENT" sur l'annonce</span>
                        </span>
                    </label>

                    <label class="flex items-start">
                        <input type="checkbox" name="accept_exchange" value="1" 
                            {{ old('accept_exchange', $listing->accept_exchange) ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">J'accepte les échanges</span>
                        </span>
                    </label>

                    <label class="flex items-start">
                        <input type="checkbox" name="negotiable" value="1" 
                            {{ old('negotiable', $listing->negotiable) ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3">
                            <span class="text-sm font-medium text-gray-900">Prix négociable</span>
                        </span>
                    </label>
                </div>
            </div>

            {{-- Statut --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Statut de l'annonce</h2>
                
                <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="active" {{ old('status', $listing->status) == 'active' ? 'selected' : '' }}>
                        Active (visible sur le site)
                    </option>
                    <option value="paused" {{ old('status', $listing->status) == 'paused' ? 'selected' : '' }}>
                        En pause (temporairement masquée)
                    </option>
                    <option value="sold" {{ old('status', $listing->status) == 'sold' ? 'selected' : '' }}>
                        Vendue
                    </option>
                </select>
            </div>

            {{-- Tags --}}
            <div class="bg-gray-50 rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Mots-clés</h2>
                <input type="text" name="tags" id="tags" 
                    value="{{ old('tags', $listing->tags->pluck('name')->implode(', ')) }}"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                    placeholder="Ex: mathématiques, L1, université">
            </div>

            {{-- Boutons d'action --}}
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <div class="flex items-center space-x-3">
                    <a href="{{ route('listings.show', $listing) }}" 
                        class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium">
                        Annuler
                    </a>
                    <button type="button" onclick="confirmDelete()" 
                        class="px-6 py-3 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 font-medium">
                        Supprimer
                    </button>
                </div>
                <button type="submit" 
                    class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                    Enregistrer les modifications
                </button>
            </div>
        </form>

        {{-- Formulaire de suppression (caché) --}}
        <form id="delete-form" action="{{ route('listings.destroy', $listing) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

@push('scripts')
<script>
// Réutiliser le même code de recherche d'arrêts que create.blade.php
// (Code identique pour la recherche d'arrêts)

// Prévisualisation des nouvelles images
document.getElementById('images').addEventListener('change', function(e) {
    const previewDiv = document.getElementById('image_preview');
    previewDiv.innerHTML = '';
    
    const files = Array.from(e.target.files);
    
    files.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'relative';
            div.innerHTML = `
                <img src="${e.target.result}" class="w-full h-24 object-cover rounded-lg">
                <span class="absolute bottom-1 left-1 bg-green-500 text-white text-xs px-2 py-1 rounded">Nouvelle</span>
            `;
            previewDiv.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
});

function confirmDelete() {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette annonce ? Cette action est irréversible.')) {
        document.getElementById('delete-form').submit();
    }
}
</script>
@endpush
@endsection