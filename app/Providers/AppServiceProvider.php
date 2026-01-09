<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use App\Models\User;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Enregistrer les services
        $this->app->singleton(\App\Services\GtfsImportService::class);
        $this->app->singleton(\App\Services\GtfsRealtimeService::class);
        $this->app->singleton(\App\Services\GeographicSearchService::class);
        $this->app->singleton(\App\Services\ImageProcessingService::class);
        $this->app->singleton(\App\Services\NotificationService::class);
    }

    public function boot(): void
    {
        // Empêcher le lazy loading en développement
        Model::preventLazyLoading(! app()->isProduction());
        
        // Empêcher le silencing des attributs non fillable
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
        
        // Gate pour les admins
        Gate::define('access-admin', function (User $user) {
            return $user->is_admin;
        });
    }
}