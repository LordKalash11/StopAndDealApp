<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Stop & Deal') }} - @yield('title', 'Petites annonces géolocalisées')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50">
    <!-- Navigation -->
    @include('layouts.navigation')

    <!-- Page Content -->
    <main>
        <!-- Flash Messages -->
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg" role="alert">
                    <p class="font-medium">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg" role="alert">
                    <p class="font-medium">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg" role="alert">
                    <p class="font-medium">Erreurs :</p>
                    <ul class="mt-2 list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    @include('layouts.footer')

    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @stack('scripts')
</body>
</html>

{{-- resources/views/layouts/navigation.blade.php --}}
<nav class="bg-white shadow-sm sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo et titre -->
            <div class="flex items-center">
                <a href="{{ route('listings.index') }}" class="flex items-center space-x-2">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </div>
                    <div class="hidden md:block">
                        <span class="text-xl font-bold text-gray-900">Stop & Deal</span>
                        <p class="text-xs text-gray-500">Achat/vente aux arrêts Irigo</p>
                    </div>
                </a>

                <!-- Navigation principale -->
                <div class="hidden md:flex ml-10 space-x-8">
                    <a href="{{ route('listings.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium {{ request()->routeIs('listings.*') ? 'text-blue-600' : '' }}">
                        Annonces
                    </a>
                    <a href="{{ route('map.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium {{ request()->routeIs('map.*') ? 'text-blue-600' : '' }}">
                        Carte
                    </a>
                </div>
            </div>

            <!-- Actions utilisateur -->
            <div class="flex items-center space-x-4">
                @auth
                    <!-- Messages -->
                    <a href="{{ route('messages.index') }}" class="relative p-2 text-gray-600 hover:text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        @if(auth()->user()->unreadMessagesCount() > 0)
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                                {{ auth()->user()->unreadMessagesCount() }}
                            </span>
                        @endif
                    </a>

                    <!-- Favoris -->
                    <a href="{{ route('dashboard.favorites') }}" class="relative p-2 text-gray-600 hover:text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                    </a>

                    <!-- Bouton "Déposer une annonce" -->
                    <a href="{{ route('listings.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
                        Déposer une annonce
                    </a>

                    <!-- Dropdown utilisateur -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center space-x-2">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-full">
                            <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-50">
                            <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                Mon tableau de bord
                            </a>
                            <a href="{{ route('dashboard.listings') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                Mes annonces
                            </a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                Mon profil
                            </a>
                            <hr class="my-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    Déconnexion
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        Connexion
                    </a>
                    <a href="{{ route('register') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
                        S'inscrire
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- resources/views/layouts/footer.blade.php --}}
<footer class="bg-white border-t border-gray-200 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- À propos -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-4">À propos</h3>
                <p class="text-sm text-gray-600">
                    Stop & Deal facilite l'achat et la vente entre étudiants en utilisant les arrêts du réseau Irigo comme points de retrait.
                </p>
            </div>

            <!-- Liens utiles -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Liens utiles</h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    <li><a href="#" class="hover:text-blue-600">Comment ça marche ?</a></li>
                    <li><a href="#" class="hover:text-blue-600">Conditions d'utilisation</a></li>
                    <li><a href="#" class="hover:text-blue-600">Politique de confidentialité</a></li>
                    <li><a href="#" class="hover:text-blue-600">Aide & Support</a></li>
                </ul>
            </div>

            <!-- Catégories -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Catégories</h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    @foreach(\App\Models\Category::active()->ordered()->limit(5)->get() as $category)
                        <li>
                            <a href="{{ route('categories.show', $category->slug) }}" class="hover:text-blue-600">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Contact</h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    <li>Email: contact@stopanddeal.fr</li>
                    <li>Angers, France</li>
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-8 border-t border-gray-200 text-center text-sm text-gray-600">
            <p>&copy; {{ date('Y') }} Stop & Deal. Tous droits réservés.</p>
            <p class="mt-1">Propulsé par les données OpenData Irigo d'Angers</p>
        </div>
    </div>
</footer>