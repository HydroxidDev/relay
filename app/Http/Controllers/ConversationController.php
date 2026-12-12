<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConversationController extends Controller
{
    // ── List all conversations for the logged-in user ──────────
    public function index()
    {
        $user = Auth::user();

        // Load conversations (skip the bot conversation — shown separately)
        $conversations = $user->conversations()
            ->with(['users', 'latestMessage.utilisateur'])
            ->where('titre', '!=', '__nova_bot__')
            ->orderByDesc('updated_at')
            ->get();

        // All other users for the sidebar
        $allUsers = Utilisateur::where('id', '!=', $user->id)
                               ->orderBy('prenom')
                               ->get();

        // Pending friend requests waiting for the current user to respond
        $pendingRequests = $user->pendingRequests();

        // Accepted friends list
        $friends = $user->friends();

        // IDs of users who have a pending request FROM me (so we show "Pending" instead of "Add")
        $sentPendingIds = \App\Models\FriendRequest::where('sender_id', $user->id)
            ->where('status', 'pending')
            ->pluck('receiver_id')
            ->toArray();

        // IDs of my accepted friends (to show "Message" instead of "Add Friend")
        $friendIds = $friends->pluck('id')->toArray();

        return view('conversations.index', compact(
            'conversations', 'user', 'allUsers',
            'pendingRequests', 'friends', 'sentPendingIds', 'friendIds'
        ));
    }

    // ── Show "start private chat" page ─────────────────────────
    public function createPrivate()
    {
        $users = Utilisateur::where('id', '!=', Auth::id())
                            ->orderBy('prenom')
                            ->get();

        return view('conversations.create-private', compact('users'));
    }

    // ── Start a private chat (or open existing one) ─────────────
    public function storePrivate(Request $request)
    {
        $currentUser = Auth::user();

        $request->validate([
            'user_id' => ['required', 'integer', 'exists:utilisateurs,id'],
        ]);

        // Cannot start a chat with yourself
        if ((int) $request->user_id === $currentUser->id) {
            return back()->withErrors(['user_id' => 'Vous ne pouvez pas vous écrire à vous-même.']);
        }

        $otherId = (int) $request->user_id;

        // Check if a private conversation between these two users already exists
        // If yes, just open it — don't create a duplicate
        $existing = Conversation::where('type', 'private')
            ->whereHas('users', fn($q) => $q->where('utilisateurs.id', $currentUser->id))
            ->whereHas('users', fn($q) => $q->where('utilisateurs.id', $otherId))
            ->first();

        if ($existing) {
            return redirect()->route('conversations.show', $existing->id);
        }

        // Create a new private conversation and add both users
        $conversation = Conversation::create(['type' => 'private', 'titre' => null]);
        $conversation->users()->attach([$currentUser->id, $otherId]);

        return redirect()->route('conversations.show', $conversation->id);
    }

    // ── Show "create group" form ───────────────────────────────
    public function createGroup()
    {
        $users = Utilisateur::where('id', '!=', Auth::id())
                            ->orderBy('prenom')
                            ->get();

        return view('conversations.create-group', compact('users'));
    }

    // ── Create a group conversation ─────────────────────────────
    public function storeGroup(Request $request)
    {
        $currentUser = Auth::user();

        $request->validate([
            'titre'      => ['required', 'string', 'max:150'],
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:utilisateurs,id'],
        ]);

        $conversation = Conversation::create([
            'type'  => 'group',
            'titre' => $request->titre,
        ]);

        // Add the creator + all selected members, remove duplicates
        $members = array_unique(
            array_merge([$currentUser->id], array_map('intval', $request->user_ids))
        );
        $conversation->users()->attach($members);

        return redirect()->route('conversations.show', $conversation->id);
    }

    // ── Show a conversation with its messages ───────────────────
    public function show(int $id)
    {
        $user = Auth::user();

        // findOrFail via the user's own conversations → automatic authorization
        // If the user is NOT in this conversation, they get a 404 error
        $conversation = $user->conversations()
            ->with(['users', 'messages.utilisateur'])
            ->findOrFail($id);

        return view('conversations.show', compact('conversation', 'user'));
    }
}
