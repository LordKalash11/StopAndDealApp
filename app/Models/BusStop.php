<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use MatanYadaev\EloquentSpatial\Objects\Point;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class BusStop extends Model
{
    use HasFactory, HasSpatial;

    protected $fillable = [
        'stop_id',
        'stop_code',
        'stop_name',
        'stop_lat',
        'stop_lon',
        'location',
        'zone_id',
        'stop_desc',
        'stop_url',
        'location_type',
        'parent_station',
        'wheelchair_boarding',
        'platform_code',
    ];

    protected $casts = [
        'stop_lat' => 'decimal:8',
        'stop_lon' => 'decimal:8',
        'location' => Point::class,
    ];

    protected $appends = ['coordinates', 'has_active_listings'];

    // Relations
    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function activeListings()
    {
        return $this->listings()->available()->published();
    }

    public function routes()
    {
        return $this->belongsToMany(Route::class, 'stop_routes')
            ->withTimestamps();
    }

    public function stopTimes()
    {
        return $this->hasMany(StopTime::class);
    }

    // Accessors
    public function getCoordinatesAttribute(): array
    {
        return [
            'lat' => (float) $this->stop_lat,
            'lon' => (float) $this->stop_lon,
        ];
    }

    public function getHasActiveListingsAttribute(): bool
    {
        return $this->listings_count > 0;
    }

    public function getRoutesListAttribute(): string
    {
        return $this->routes->pluck('route_short_name')->join(', ');
    }

    // Scopes
    public function scopeNearby(Builder $query, float $lat, float $lon, float $radiusKm = 5): Builder
    {
        return $query->selectRaw("
            *,
            ROUND(
                ST_Distance(
                    location,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                )
            ) as distance_meters
        ", [$lon, $lat])
        ->whereRaw("
            ST_DWithin(
                location,
                ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                ?
            )
        ", [$lon, $lat, $radiusKm * 1000])
        ->orderBy('distance_meters');
    }

    public function scopeWithActiveListings(Builder $query): Builder
    {
        return $query->where('listings_count', '>', 0);
    }

    public function scopeOnRoute(Builder $query, $routeId): Builder
    {
        return $query->whereHas('routes', function($q) use ($routeId) {
            $q->where('routes.id', $routeId);
        });
    }

    public function scopeAccessible(Builder $query): Builder
    {
        return $query->where('wheelchair_boarding', '1');
    }

    // Methods
    public function distanceTo(float $lat, float $lon): float
    {
        return \DB::selectOne("
            SELECT ROUND(
                ST_Distance(
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                    location
                )
            ) as distance
        ", [$lon, $lat])->distance;
    }

    public function updateListingsCount(): void
    {
        $this->listings_count = $this->activeListings()->count();
        $this->save();
    }
}