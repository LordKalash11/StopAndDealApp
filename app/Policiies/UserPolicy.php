<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * Voir un message
     */
    public function view(User $user, Message $message): bool
    {
        return $message->belongsToUser($user);
    }

    /**
     * Supprimer un message
     */
    public function delete(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id || $user->is_admin;
    }
}