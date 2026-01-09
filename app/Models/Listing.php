<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Listing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'bus_stop_id',
        'category_id',
        'title',
        'description',
        'price',
        'locker_code',
        'locker_number',
        'condition',
        'status',
        'reserved_by',
        'reserved_at',
        'sold_at',
        'is_featured',
        'is_urgent',
        'expires_at',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'reserved_at' => 'datetime',
        'sold_at' => 'datetime',
        'expires_at' => 'datetime',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_urgent' => 'boolean',
    ];

    protected $appends = ['price_formatted', 'is_available', 'days_online'];

    protected $with = ['category', 'busStop'];

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function busStop()
    {
        return $this->belongsTo(BusStop::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ListingImage::class)->orderBy('order');
    }

    public function primaryImage()
    {
        return $this->hasOne(ListingImage::class)->where('is_primary', true);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function reservedByUser()
    {
        return $this->belongsTo(User::class, 'reserved_by');
    }

    // Accessors
    public function getPriceFormattedAttribute(): string
    {
        return number_format($this->price, 2, ',', ' ') . ' €';
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->status === 'available';
    }

    public function getDaysOnlineAttribute(): int
    {
        return $this->published_at ? $this->published_at->diffInDays(now()) : 0;
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $image = $this->primaryImage ?? $this->images->first();
        
        return $image ? asset('storage/' . $image->path) : null;
    }

    public function getLockerCodeMaskedAttribute(): string
    {
        return '****';
    }

    // Scopes
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available')
            ->whereNull('deleted_at')
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeUrgent(Builder $query): Builder
    {
        return $query->where('is_urgent', true);
    }

    public function scopeByCategory(Builder $query, $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByStop(Builder $query, $stopId): Builder
    {
        return $query->where('bus_stop_id', $stopId);
    }

    public function scopeByRoute(Builder $query, $routeId): Builder
    {
        return $query->whereHas('busStop.routes', function($q) use ($routeId) {
            $q->where('routes.id', $routeId);
        });
    }

    public function scopePriceRange(Builder $query, $min = null, $max = null): Builder
    {
        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }
        
        return $query;
    }

    public function scopeCondition(Builder $query, $condition): Builder
    {
        return $query->where('condition', $condition);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->whereRaw(
            "to_tsvector('french', title || ' ' || description) @@ plainto_tsquery('french', ?)",
            [$term]
        );
    }

    public function scopeNearby(Builder $query, float $lat, float $lon, float $radiusKm): Builder
    {
        return $query->whereHas('busStop', function($q) use ($lat, $lon, $radiusKm) {
            $q->nearby($lat, $lon, $radiusKm);
        });
    }

    public function scopeRecent(Builder $query, int $days = 7): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopePopular(Builder $query): Builder
    {
        return $query->orderBy('views_count', 'desc')
            ->orderBy('favorites_count', 'desc');
    }

    // Methods
    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    public function publish(): void
    {
        $this->update([
            'status' => 'available',
            'published_at' => now(),
            'expires_at' => now()->addDays(config('app.listing_expiration_days', 60)),
        ]);
    }

    public function reserve(User $user): bool
    {
        if ($this->status !== 'available') {
            return false;
        }

        return $this->update([
            'status' => 'reserved',
            'reserved_by' => $user->id,
            'reserved_at' => now(),
        ]);
    }

    public function cancelReservation(): bool
    {
        if ($this->status !== 'reserved') {
            return false;
        }

        return $this->update([
            'status' => 'available',
            'reserved_by' => null,
            'reserved_at' => null,
        ]);
    }

    public function markAsSold(): bool
    {
        if ($this->status !== 'reserved') {
            return false;
        }

        $result = $this->update([
            'status' => 'sold',
            'sold_at' => now(),
        ]);

        if ($result) {
            $this->user->increment('total_sales');
        }

        return $result;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function canBeEditedBy(User $user): bool
    {
        return $this->isOwnedBy($user) && in_array($this->status, ['draft', 'available']);
    }

    public function canBeReservedBy(User $user): bool
    {
        return $this->status === 'available' 
            && !$this->isOwnedBy($user)
            && !$user->is_banned;
    }

    public function userCanSeeLockerCode(User $user): bool
    {
        return ($this->status === 'reserved' && $this->reserved_by === $user->id)
            || $this->isOwnedBy($user);
    }
}