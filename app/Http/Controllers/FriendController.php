<?php

namespace App\Http\Controllers;

/*
 * FriendController — handles friend requests between users.
 *
 * Actions:
 *   send($id)     → POST /friends/send/{id}    — send a request to user $id
 *   accept($id)   → POST /friends/accept/{id}  — accept request from user $id
 *   decline($id)  → POST /friends/decline/{id} — decline request from user $id
 *   remove($id)   → POST /friends/remove/{id}  — unfriend user $id
 *
 * All actions redirect back to the conversations index page so the
 * user sees the updated friends list immediately.
 *
 * Security: each action verifies the request exists and that the
 * logged-in user is allowed to perform that action on it.
 */

use App\Models\FriendRequest;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FriendController extends Controller
{
    // ── Send a friend request ─────────────────────────────────
    public function send(int $receiverId)
    {
        $sender = Auth::user();

        // Cannot friend yourself
        if ($sender->id === $receiverId) {
            return back()->with('error', "Vous ne pouvez pas vous ajouter vous-même.");
        }

        // Check the target user actually exists
        $receiver = Utilisateur::findOrFail($receiverId);

        // Don't create a duplicate request (the UNIQUE constraint in the DB
        // would throw an error — we check first to give a friendly message)
        $alreadyExists = FriendRequest::where(function ($q) use ($sender, $receiverId) {
            $q->where('sender_id', $sender->id)
              ->where('receiver_id', $receiverId);
        })->orWhere(function ($q) use ($sender, $receiverId) {
            // Also check the reverse direction — maybe they already sent us one
            $q->where('sender_id', $receiverId)
              ->where('receiver_id', $sender->id);
        })->first();

        if ($alreadyExists) {
            if ($alreadyExists->isAccepted()) {
                return back()->with('info', "Vous êtes déjà amis avec {$receiver->full_name}.");
            }
            return back()->with('info', "Une demande existe déjà avec {$receiver->full_name}.");
        }

        // Create the friend request
        FriendRequest::create([
            'sender_id'   => $sender->id,
            'receiver_id' => $receiverId,
            'status'      => 'pending',
        ]);

        return back()->with('success', "Demande d'amitié envoyée à {$receiver->full_name} !");
    }

    // ── Accept a friend request ───────────────────────────────
    public function accept(int $requestId)
    {
        $user = Auth::user();

        // Find the request and make sure it was sent TO the current user
        $friendRequest = FriendRequest::where('id', $requestId)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $friendRequest->update(['status' => 'accepted']);

        $senderName = $friendRequest->sender->full_name;
        return back()->with('success', "Vous êtes maintenant ami(e) avec {$senderName} !");
    }

    // ── Decline a friend request ──────────────────────────────
    public function decline(int $requestId)
    {
        $user = Auth::user();

        // Only the receiver can decline
        $friendRequest = FriendRequest::where('id', $requestId)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // Delete the row entirely — no need to keep declined requests
        $friendRequest->delete();

        return back()->with('info', "Demande d'amitié refusée.");
    }

    // ── Remove a friend (unfriend) ────────────────────────────
    public function remove(int $userId)
    {
        $user = Auth::user();

        // Find the accepted friendship row (could be in either direction)
        $friendship = FriendRequest::where('status', 'accepted')
            ->where(function ($q) use ($user, $userId) {
                $q->where('sender_id', $user->id)->where('receiver_id', $userId);
            })
            ->orWhere(function ($q) use ($user, $userId) {
                $q->where('sender_id', $userId)->where('receiver_id', $user->id);
            })
            ->first();

        if ($friendship) {
            $friendship->delete();
        }

        return back()->with('info', "Ami(e) supprimé(e).");
    }
}
