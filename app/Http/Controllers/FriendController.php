<?php

namespace App\Http\Controllers;

use App\Models\FriendRequest;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Auth;

class FriendController extends Controller
{
    public function send(int $receiverId)
    {
        $sender = Auth::user();

        if ($sender->id === $receiverId) {
            return back()->with('error', __('app.flash_cant_self'));
        }

        $receiver = Utilisateur::findOrFail($receiverId);

        // Check if any request already exists in either direction
        $exists = FriendRequest::where(function ($q) use ($sender, $receiverId) {
            $q->where('sender_id', $sender->id)->where('receiver_id', $receiverId);
        })->orWhere(function ($q) use ($sender, $receiverId) {
            $q->where('sender_id', $receiverId)->where('receiver_id', $sender->id);
        })->first();

        if ($exists) {
            $msg = $exists->isAccepted()
                ? __('app.flash_already_friends', ['name' => $receiver->full_name])
                : __('app.flash_request_exists', ['name' => $receiver->full_name]);
            return back()->with('info', $msg);
        }

        FriendRequest::create(['sender_id' => $sender->id, 'receiver_id' => $receiverId, 'status' => 'pending']);

        return back()->with('success', __('app.flash_friend_sent', ['name' => $receiver->full_name]));
    }

    public function accept(int $requestId)
    {
        $req = FriendRequest::where('id', $requestId)
            ->where('receiver_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        $req->update(['status' => 'accepted']);

        return back()->with('success', __('app.flash_accepted', ['name' => $req->sender->full_name]));
    }

    public function decline(int $requestId)
    {
        FriendRequest::where('id', $requestId)
            ->where('receiver_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail()
            ->delete();

        return back()->with('info', __('app.flash_declined'));
    }

    public function remove(int $userId)
    {
        FriendRequest::where('status', 'accepted')
            ->where(fn($q) => $q->where('sender_id', Auth::id())->where('receiver_id', $userId))
            ->orWhere(fn($q) => $q->where('sender_id', $userId)->where('receiver_id', Auth::id()))
            ->delete();

        return back()->with('info', __('app.flash_unfriended'));
    }
}
