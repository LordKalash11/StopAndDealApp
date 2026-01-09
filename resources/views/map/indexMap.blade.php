@extends('layouts.app')

@section('title', 'Carte des annonces')

@push('styles')
<style>
    #main-map {
        height: calc(100vh - 120px);
    }
    
    .leaflet-popup-content {
        margin: 0;
        padding: 0;
        min-width: 280px;
    }
    
    .map-sidebar {
        height: calc(100vh - 120px);
        overflow-y: auto;
    }
    
    .route-legend {
        max-height: 200px;
        overflow-y: auto;
    }
    
    .cluster-icon {
        background-color: rgba(59, 130, 246, 0.8);
        border-radius: 50%;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        border: 3px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    }
</style>
@endpush

@section('content')
<div class="flex h-screen">
    {{-- Sidebar des filtres --}}
    <div class="w-80 bg-white border-r border-gray-200 map-sidebar">
        <div class="p-4 border-b border-gray-200 bg-gradient-to-r from-blue-500 to-purple-600">
            <h1 class="text-xl font-bold text-white mb-1">Carte des annonces</h1>
            <p class="text-sm text-blue-100">{{ $totalListings }} annonces disponibles</p>
        </div>

        {{-- Filtres --}}
        <div class="p-4 space-y-4">
            {{-- Recherche rapide --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Rechercher</label>
                <input type="text" id="search-input" 
                    placeholder="Nom, catégorie, arrêt..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
            </div>

            {{-- Catégories --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Catégories</label>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" value="all" checked
                            class="category-filter w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span>Toutes les catégories</span>
                        <span class="ml-auto text-xs text-gray-500">({{ $totalListings }})</span>
                    </label>
                    @foreach($categories as $category)
                        <label class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" value="{{ $category->id }}" checked
                                class="category-filter w-4 h-4 text-blue-600 border-gray-300 rounded">
                            <span class="w-3 h-3 rounded-full" style="background-color: {{ $category->color }}"></span>
                            <span>{{ $category->name }}</span>
                            <span class="ml-auto text-xs text-gray-500">({{ $category->active_listings_count }})</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Prix --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Fourchette de prix</label>
                <div class="flex items-center space-x-2">
                    <input type="number" id="min-price" placeholder="Min" min="0"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <span class="text-gray-500">-</span>
                    <input type="number" id="max-price" placeholder="Max" min="0"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>

            {{-- État --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">État</label>
                <div class="space-y-2">
                    @foreach(['new' => 'Neuf', 'like_new' => 'Comme neuf', 'good' => 'Bon état', 'fair' => 'Correct', 'poor' => 'Usé'] as $value => $label)
                        <label class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" value="{{ $value }}" checked
                                class="condition-filter w-4 h-4 text-blue-600 border-gray-300 rounded">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Lignes de transport --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Lignes de transport</label>
                <div class="route-legend space-y-2">
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" value="all" checked
                            class="route-filter w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span>Toutes les lignes</span>
                    </label>
                    @foreach($routes as $route)
                        <label class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" value="{{ $route->id }}" checked
                                class="route-filter w-4 h-4 text-blue-600 border-gray-300 rounded">
                            <span class="px-2 py-0.5 text-xs font-semibold rounded text-white" 
                                style="background-color: #{{ $route->route_color }}">
                                {{ $route->route_short_name }}
                            </span>
                            <span>{{ $route->route_long_name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Options supplémentaires --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Options</label>
                <div class="space-y-2">
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" id="urgent-only" class="w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span>Annonces urgentes uniquement</span>
                    </label>
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" id="with-photo" class="w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span>Avec photo uniquement</span>
                    </label>
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" id="negotiable" class="w-4 h-4 text-blue-600 border-gray-300 rounded">
                        <span>Prix négociable</span>
                    </label>
                </div>
            </div>

            {{-- Boutons d'action --}}
            <div class="pt-4 border-t border-gray-200 space-y-2">
                <button onclick="applyFilters()" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 rounded-lg">
                    Appliquer les filtres
                </button>
                <button onclick="resetFilters()" 
                    class="w-full border border-gray-300 text-gray-700 hover:bg-gray-50 font-medium py-2 rounded-lg">
                    Réinitialiser
                </button>
                <button onclick="centerOnMyLocation()" 
                    class="w-full border border-blue-300 text-blue-600 hover:bg-blue-50 font-medium py-2 rounded-lg flex items-center justify-center space-x-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    </svg>
                    <span>Me localiser</span>
                </button>
            </div>
        </div>

        {{-- Statistiques en temps réel --}}
        <div class="p-4 border-t border-gray-200 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Résultats</h3>
            <div class="text-sm text-gray-600">
                <div class="flex justify-between mb-1">
                    <span>Annonces affichées :</span>
                    <span id="displayed-count" class="font-medium">{{ $totalListings }}</span>
                </div>
                <div class="flex justify-between mb-1">
                    <span>Arrêts concernés :</span>
                    <span id="stops-count" class="font-medium">{{ $totalStops }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Prix moyen :</span>
                    <span id="avg-price" class="font-medium">{{ number_format($averagePrice, 2) }}€</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Carte principale --}}
    <div class="flex-1 relative">
        <div id="main-map"></div>

        {{-- Légende flottante --}}
        <div class="absolute top-4 right-4 bg-white rounded-lg shadow-lg p-4 max-w-xs">
            <h3 class="text-sm font-semibold text-gray-900 mb-2 flex items-center">
                <svg class="w-4 h-4 mr-1 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
                Légende
            </h3>
            <div class="space-y-2 text-xs">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 bg-blue-500 rounded-full border-2 border-white shadow"></div>
                    <span>Arrêt avec annonces</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 bg-red-500 rounded-full border-2 border-white shadow"></div>
                    <span>Arrêt avec annonces urgentes</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 bg-green-500 rounded-full border-2 border-white shadow"></div>
                    <span>Votre position</span>
                </div>
            </div>
        </div>

        {{-- Contrôles de vue --}}
        <div class="absolute bottom-4 right-4 bg-white rounded-lg shadow-lg p-2 flex space-x-2">
            <button onclick="toggleClustering()" id="cluster-btn"
                class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </button>
            <button onclick="toggleHeatmap()" id="heatmap-btn"
                class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </button>
            <button onclick="showAllRoutes()" 
                class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
            </button>
        </div>

        {{-- Compteur de sélection --}}
        <div id="selection-info" class="absolute bottom-4 left-4 bg-white rounded-lg shadow-lg p-3 hidden">
            <p class="text-sm font-medium text-gray-900">
                <span id="selection-count">0</span> annonce(s) sélectionnée(s)
            </p>
            <button onclick="clearSelection()" class="text-xs text-blue-600 hover:text-blue-700 mt-1">
                Effacer la sélection
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">

<script>
let map;
let markers = [];
let markerClusterGroup;
let userLocationMarker;
let allListingsData = [];
let routeLayers = {};
let clusteringEnabled = true;

// Initialiser la carte
function initMap() {
    // Centre sur Angers
    map = L.map('main-map').setView([47.4784, -0.5632], 13);

    // Fond de carte OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // Initialiser le groupe de clusters
    markerClusterGroup = L.markerClusterGroup({
        iconCreateFunction: function(cluster) {
            const childCount = cluster.getChildCount();
            let c = 'cluster-icon ';
            if (childCount < 10) {
                c += 'marker-cluster-small';
            } else if (childCount < 50) {
                c += 'marker-cluster-medium';
            } else {
                c += 'marker-cluster-large';
            }
            
            return L.divIcon({
                html: '<div style="width: 40px; height: 40px;" class="' + c + '">' + childCount + '</div>',
                className: 'marker-cluster',
                iconSize: L.point(40, 40)
            });
        },
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true
    });

    map.addLayer(markerClusterGroup);

    // Charger les données
    loadListingsData();
}

// Charger les données des annonces
function loadListingsData() {
    fetch('/api/listings/map-data')
        .then(response => response.json())
        .then(data => {
            allListingsData = data.listings;
            displayMarkers(allListingsData);
        })
        .catch(error => {
            console.error('Erreur lors du chargement des données:', error);
        });
}

// Afficher les marqueurs
function displayMarkers(listings) {
    // Effacer les marqueurs existants
    markerClusterGroup.clearLayers();
    markers = [];

    listings.forEach(listing => {
        const stop = listing.bus_stop;
        const hasUrgent = listing.is_urgent;
        
        // Couleur du marqueur selon l'urgence
        const markerColor = hasUrgent ? '#ef4444' : '#3b82f6';
        
        // Créer une icône personnalisée
        const icon = L.divIcon({
            html: `
                <div style="background-color: ${markerColor}; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center;">
                    <span style="color: white; font-size: 12px; font-weight: bold;">${listing.count}</span>
                </div>
            `,
            className: '',
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -15]
        });

        const marker = L.marker([stop.stop_lat, stop.stop_lon], { icon: icon });
        
        // Contenu du popup
        const popupContent = createPopupContent(listing, stop);
        marker.bindPopup(popupContent, {
            maxWidth: 300,
            className: 'custom-popup'
        });

        // Stocker les données
        marker.listingData = listing;
        markers.push(marker);
        markerClusterGroup.addLayer(marker);
    });

    // Mettre à jour les statistiques
    updateStats(listings);
}

// Créer le contenu du popup
function createPopupContent(listing, stop) {
    const listings = listing.listings || [];
    
    let content = `
        <div class="p-3">
            <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
                <div>
                    <h3 class="font-bold text-gray-900">${stop.stop_name}</h3>
                    <p class="text-xs text-gray-500">${listing.count} annonce(s) disponible(s)</p>
                </div>
                <button onclick="viewStopDetails('${stop.id}')" class="text-blue-600 hover:text-blue-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 9l3 3m0 0l-3 3m3-3H8m13 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </button>
            </div>
            
            <div class="flex flex-wrap gap-1 mb-3">
                ${stop.routes.map(route => `
                    <span class="px-2 py-0.5 text-xs font-semibold rounded text-white" 
                        style="background-color: #${route.route_color}">
                        ${route.route_short_name}
                    </span>
                `).join('')}
            </div>
            
            <div class="space-y-2 max-h-64 overflow-y-auto">
    `;

    listings.slice(0, 3).forEach(item => {
        content += `
            <a href="/listings/${item.id}" class="block border border-gray-200 rounded-lg p-2 hover:bg-gray-50 transition">
                <div class="flex space-x-2">
                    <img src="${item.image_url || 'https://via.placeholder.com/80x80?text=No+Image'}" 
                        alt="${item.title}" class="w-16 h-16 object-cover rounded">
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-sm text-gray-900 truncate">${item.title}</p>
                        <p class="text-xs text-gray-500 mb-1">${item.category_name}</p>
                        <p class="text-blue-600 font-bold text-sm">${item.price}€</p>
                        ${item.is_urgent ? '<span class="inline-block text-xs bg-red-500 text-white px-2 py-0.5 rounded font-bold">URGENT</span>' : ''}
                    </div>
                </div>
            </a>
        `;
    });

    if (listings.length > 3) {
        content += `
            <a href="/listings?bus_stop_id=${stop.id}" 
                class="block text-center text-sm text-blue-600 hover:text-blue-700 font-medium py-2">
                Voir les ${listings.length - 3} autres annonces →
            </a>
        `;
    }

    content += `
            </div>
        </div>
    `;

    return content;
}

// Appliquer les filtres
function applyFilters() {
    const searchTerm = document.getElementById('search-input').value.toLowerCase();
    const minPrice = parseFloat(document.getElementById('min-price').value) || 0;
    const maxPrice = parseFloat(document.getElementById('max-price').value) || Infinity;
    
    const selectedCategories = Array.from(document.querySelectorAll('.category-filter:checked'))
        .map(cb => cb.value);
    
    const selectedConditions = Array.from(document.querySelectorAll('.condition-filter:checked'))
        .map(cb => cb.value);
    
    const selectedRoutes = Array.from(document.querySelectorAll('.route-filter:checked'))
        .map(cb => cb.value);
    
    const urgentOnly = document.getElementById('urgent-only').checked;
    const withPhoto = document.getElementById('with-photo').checked;
    const negotiable = document.getElementById('negotiable').checked;

    const filteredListings = allListingsData.filter(listing => {
        // Filtre de recherche
        if (searchTerm && !listing.title.toLowerCase().includes(searchTerm) && 
            !listing.bus_stop.stop_name.toLowerCase().includes(searchTerm)) {
            return false;
        }

        // Filtre de prix (sur les annonces individuelles)
        const listingInPriceRange = listing.listings.some(item => 
            item.price >= minPrice && item.price <= maxPrice
        );
        if (!listingInPriceRange) return false;

        // Filtre de catégorie
        if (!selectedCategories.includes('all')) {
            const hasMatchingCategory = listing.listings.some(item => 
                selectedCategories.includes(item.category_id.toString())
            );
            if (!hasMatchingCategory) return false;
        }

        // Filtre d'état
        const hasMatchingCondition = listing.listings.some(item => 
            selectedConditions.includes(item.condition)
        );
        if (!hasMatchingCondition) return false;

        // Filtre de lignes
        if (!selectedRoutes.includes('all')) {
            const hasMatchingRoute = listing.bus_stop.routes.some(route => 
                selectedRoutes.includes(route.id.toString())
            );
            if (!hasMatchingRoute) return false;
        }

        // Filtre urgent
        if (urgentOnly && !listing.is_urgent) return false;

        // Filtre avec photo
        if (withPhoto) {
            const hasPhoto = listing.listings.some(item => item.image_url);
            if (!hasPhoto) return false;
        }

        // Filtre négociable
        if (negotiable) {
            const isNegotiable = listing.listings.some(item => item.negotiable);
            if (!isNegotiable) return false;
        }

        return true;
    });

    displayMarkers(filteredListings);
}

// Réinitialiser les filtres
function resetFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('min-price').value = '';
    document.getElementById('max-price').value = '';
    
    document.querySelectorAll('.category-filter, .condition-filter, .route-filter').forEach(cb => {
        cb.checked = true;
    });
    
    document.getElementById('urgent-only').checked = false;
    document.getElementById('with-photo').checked = false;
    document.getElementById('negotiable').checked = false;
    
    displayMarkers(allListingsData);
}

// Centrer sur la position de l'utilisateur
function centerOnMyLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(position => {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            
            map.setView([lat, lon], 15);
            
            // Ajouter un marqueur pour la position
            if (userLocationMarker) {
                map.removeLayer(userLocationMarker);
            }
            
            userLocationMarker = L.marker([lat, lon], {
                icon: L.divIcon({
                    html: '<div style="background-color: #10b981; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>',
                    className: '',
                    iconSize: [20, 20]
                })
            }).addTo(map);
            
            userLocationMarker.bindPopup('Vous êtes ici').openPopup();
        }, error => {
            alert('Impossible de récupérer votre position');
        });
    } else {
        alert('La géolocalisation n\'est pas supportée par votre navigateur');
    }
}

// Toggle clustering
function toggleClustering() {
    clusteringEnabled = !clusteringEnabled;
    const btn = document.getElementById('cluster-btn');
    
    if (clusteringEnabled) {
        map.addLayer(markerClusterGroup);
        btn.classList.add('bg-blue-100', 'text-blue-600');
    } else {
        map.removeLayer(markerClusterGroup);
        markers.forEach(marker => marker.addTo(map));
        btn.classList.remove('bg-blue-100', 'text-blue-600');
    }
}

// Mettre à jour les statistiques
function updateStats(listings) {
    document.getElementById('displayed-count').textContent = listings.length;
    document.getElementById('stops-count').textContent = listings.length;
    
    const allPrices = [];
    listings.forEach(listing => {
        listing.listings.forEach(item => allPrices.push(item.price));
    });
    
    const avgPrice = allPrices.length > 0 
        ? (allPrices.reduce((a, b) => a + b, 0) / allPrices.length).toFixed(2)
        : 0;
    
    document.getElementById('avg-price').textContent = avgPrice + '€';
}

// Voir les détails d'un arrêt
function viewStopDetails(stopId) {
    window.location.href = `/listings?bus_stop_id=${stopId}`;
}

// Initialiser au chargement
document.addEventListener('DOMContentLoaded', initMap);
</script>
@endpush
@endsection