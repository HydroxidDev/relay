<?php

namespace App\Models;

/*
 * ╔══════════════════════════════════════════════════════╗
 * ║  CLASS: FriendRequest                                ║
 * ║                                                      ║
 * ║  Purpose: Represents a friend request between two   ║
 * ║           users. One user sends it, the other        ║
 * ║           accepts or declines.                       ║
 * ║                                                      ║
 * ║  Properties (columns in the DB):                    ║
 * ║    sender_id    → the user who sent the request      ║
 * ║    receiver_id  → the user who received it           ║
 * ║    status       → 'pending', 'accepted', 'declined'  ║
 * ║                                                      ║
 * ║  Methods:                                            ║
 * ║    isPending()   → true if status is 'pending'       ║
 * ║    isAccepted()  → true if status is 'accepted'      ║
 * ║                                                      ║
 * ║  Relationships:                                      ║
 * ║    sender   → belongsTo Utilisateur                  ║
 * ║    receiver → belongsTo Utilisateur                  ║
 * ╚══════════════════════════════════════════════════════╝
 *
 * UML:
 *   +-------------------------------+
 *   |       FriendRequest           |
 *   +-------------------------------+
 *   | -sender_id: int               |
 *   | -receiver_id: int             |
 *   | -status: string               |
 *   +-------------------------------+
 *   | +isPending(): bool            |
 *   | +isAccepted(): bool           |
 *   | +sender(): Utilisateur        |
 *   | +receiver(): Utilisateur      |
 *   +-------------------------------+
 */

use Illuminate\Database\Eloquent\Model;

class FriendRequest extends Model
{
    protected $fillable = ['sender_id', 'receiver_id', 'status'];

    // ── Methods ──────────────────────────────────────────────

    /**
     * Returns true if this request is still waiting for a response.
     * Usage: if ($request->isPending()) { show Accept/Decline buttons }
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Returns true if the other user accepted this request.
     * Usage: if ($request->isAccepted()) { they are friends }
     */
    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    // ── Relationships ─────────────────────────────────────────

    /**
     * The user who sent this friend request.
     * Usage: $friendRequest->sender->full_name
     */
    public function sender()
    {
        return $this->belongsTo(Utilisateur::class, 'sender_id');
    }

    /**
     * The user who received this friend request.
     * Usage: $friendRequest->receiver->full_name
     */
    public function receiver()
    {
        return $this->belongsTo(Utilisateur::class, 'receiver_id');
    }
}
