<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Message;
use App\Http\Requests\SendMessageRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Boîte de réception
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Récupérer les conversations
        $conversations = DB::table('conversations')
            ->where(function($q) use ($user) {
                $q->where('user1_id', $user->id)
                  ->orWhere('user2_id', $user->id);
            })
            ->orderByDesc('last_message_at')
            ->paginate(20);

        // Enrichir avec les détails
        $conversations->getCollection()->transform(function($conv) use ($user) {
            $otherUserId = $conv->user1_id === $user->id ? $conv->user2_id : $conv->user1_id;
            
            $conv->other_user = DB::table('users')->find($otherUserId);
            $conv->listing = DB::table('listings')->find($conv->listing_id);
            $conv->last_message = DB::table('messages')->find($conv->last_message_id);
            $conv->unread_count = $conv->user1_id === $user->id 
                ? $conv->unread_count_user1 
                : $conv->unread_count_user2;
            
            return $conv;
        });

        return view('messages.index', compact('conversations'));
    }

    /**
     * Afficher une conversation
     */
    public function show(Listing $listing, Request $request)
    {
        $user = auth()->user();
        $otherUserId = $request->input('with');

        if (!$otherUserId) {
            return redirect()->route('messages.index');
        }

        // Récupérer les messages
        $messages = Message::conversation($listing->id, $user->id, $otherUserId)
            ->with(['sender', 'recipient'])
            ->get();

        // Marquer comme lus
        Message::where('listing_id', $listing->id)
            ->where('recipient_id', $user->id)
            ->where('sender_id', $otherUserId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $otherUser = \App\Models\User::findOrFail($otherUserId);

        return view('messages.show', compact('listing', 'messages', 'otherUser'));
    }

    /**
     * Envoyer un message
     */
    public function store(SendMessageRequest $request, Listing $listing)
    {
        $this->authorize('contact', $listing);

        $message = Message::create([
            'listing_id' => $listing->id,
            'sender_id' => auth()->id(),
            'recipient_id' => $listing->user_id,
            'content' => $request->content,
            'type' => $request->type ?? 'text',
            'offer_amount' => $request->offer_amount,
        ]);

        // Notifier le destinataire
        $listing->user->notify(new \App\Notifications\NewMessage($message));

        // Rafraîchir la vue matérialisée des conversations
        DB::statement('REFRESH MATERIALIZED VIEW CONCURRENTLY conversations');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message->load('sender'),
            ]);
        }

        return back()->with('success', 'Message envoyé !');
    }

    /**
     * Supprimer un message
     */
    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);

        $message->delete();

        return back()->with('success', 'Message supprimé.');
    }

    /**
     * Marquer tous les messages comme lus
     */
    public function markAllAsRead()
    {
        Message::where('recipient_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Tous les messages ont été marqués comme lus.');
    }
}