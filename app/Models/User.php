<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'phone_verified',
        'bio',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email', // Email caché par défaut
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified' => 'boolean',
        'rating' => 'decimal:2',
        'last_active_at' => 'datetime',
        'is_banned' => 'boolean',
        'is_admin' => 'boolean',
        'password' => 'hashed',
    ];

    protected $appends = ['rating_display', 'member_since'];

    // Relations
    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function activeListings()
    {
        return $this->listings()->where('status', 'available');
    }

    public function soldListings()
    {
        return $this->listings()->where('status', 'sold');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    public function reviewsGiven()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived()
    {
        return $this->hasMany(Review::class, 'reviewed_id');
    }

    public function savedSearches()
    {
        return $this->hasMany(SavedSearch::class);
    }

    // Accessors
    public function getRatingDisplayAttribute(): string
    {
        return number_format($this->rating, 1);
    }

    public function getMemberSinceAttribute(): string
    {
        return $this->created_at->format('F Y');
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&size=200';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_banned', false);
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    // Methods
    public function hasFavorited(Listing $listing): bool
    {
        return $this->favorites()->where('listing_id', $listing->id)->exists();
    }

    public function canPostListing(): bool
    {
        if ($this->is_banned) {
            return false;
        }

        $activeCount = $this->activeListings()->count();
        $maxAllowed = config('app.max_active_listings_per_user', 20);

        return $activeCount < $maxAllowed;
    }

    public function updateRating(): void
    {
        $this->rating = $this->reviewsReceived()
            ->whereNotNull('published_at')
            ->avg('rating') ?? 0;
        
        $this->save();
    }

    public function unreadMessagesCount(): int
    {
        return $this->receivedMessages()
            ->whereNull('read_at')
            ->count();
    }

    public function markAsActive(): void
    {
        $this->update(['last_active_at' => now()]);
    }
}