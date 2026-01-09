<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'listing_id',
        'sender_id',
        'recipient_id',
        'content',
        'type',
        'offer_amount',
        'read_at',
    ];

    protected $casts = [
        'offer_amount' => 'decimal:2',
        'read_at' => 'datetime',
        'is_archived_by_sender' => 'boolean',
        'is_archived_by_recipient' => 'boolean',
    ];

    protected $appends = ['is_read', 'is_offer'];

    // Relations
    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    // Accessors
    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }

    public function getIsOfferAttribute(): bool
    {
        return $this->type === 'offer';
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser($query, User $user)
    {
        return $query->where(function($q) use ($user) {
            $q->where('sender_id', $user->id)
              ->orWhere('recipient_id', $user->id);
        });
    }

    public function scopeConversation($query, $listingId, $user1Id, $user2Id)
    {
        return $query->where('listing_id', $listingId)
            ->where(function($q) use ($user1Id, $user2Id) {
                $q->where(function($sub) use ($user1Id, $user2Id) {
                    $sub->where('sender_id', $user1Id)
                        ->where('recipient_id', $user2Id);
                })->orWhere(function($sub) use ($user1Id, $user2Id) {
                    $sub->where('sender_id', $user2Id)
                        ->where('recipient_id', $user1Id);
                });
            })
            ->orderBy('created_at');
    }

    // Methods
    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }

    public function belongsToUser(User $user): bool
    {
        return $this->sender_id === $user->id || $this->recipient_id === $user->id;
    }
}