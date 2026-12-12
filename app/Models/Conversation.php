<?php

namespace App\Models;

/*
 * ╔══════════════════════════════════════════════════════╗
 * ║  CLASS: Conversation                                 ║
 * ║  Purpose: Represents a chat thread in RELAY.         ║
 * ║           Can be private (2 users) or a group.       ║
 * ║                                                      ║
 * ║  Properties:                                         ║
 * ║    titre (nullable), type ('private' or 'group')     ║
 * ║                                                      ║
 * ║  Key methods:                                        ║
 * ║    getDisplayName()  → the name shown in the sidebar ║
 * ║    getOtherUser()    → for private chats: the other  ║
 * ║                        person in the conversation    ║
 * ║                                                      ║
 * ║  Relationships:                                      ║
 * ║    belongsToMany  Utilisateur (via conversation_user)║
 * ║    hasMany        Message                            ║
 * ╚══════════════════════════════════════════════════════╝
 */

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = ['titre', 'type'];

    // ── Relationships ─────────────────────────────────────────

    /**
     * A conversation has many members (users).
     * The pivot table is 'conversation_user'.
     */
    public function users()
    {
        return $this->belongsToMany(
            Utilisateur::class,
            'conversation_user',
            'conversation_id',  // FK for THIS model
            'user_id'           // FK for the OTHER model
        )->withPivot('rejoint_le');
    }

    /**
     * A conversation has many messages, ordered by send time (oldest first).
     */
    public function messages()
    {
        return $this->hasMany(Message::class, 'conversation_id')
                    ->orderBy('envoye_le');
    }

    /**
     * The most recent message — used for the sidebar preview.
     */
    public function latestMessage()
    {
        return $this->hasOne(Message::class, 'conversation_id')
                    ->latestOfMany('envoye_le');
    }

    // ── Methods ──────────────────────────────────────────────

    /**
     * Returns the display name for this conversation.
     *
     * - For groups: returns the titre
     * - For private chats: returns the OTHER user's full name
     *
     * We need to know the current user so we can find the "other" one.
     */
    public function getDisplayName(Utilisateur $currentUser): string
    {
        if ($this->type === 'group') {
            return $this->titre ?? 'Groupe sans nom';
        }

        $other = $this->users->firstWhere('id', '!=', $currentUser->id);
        return $other ? $other->full_name : 'Conversation privée';
    }

    /**
     * For a private conversation, returns the other participant.
     * Returns null if not found.
     */
    public function getOtherUser(Utilisateur $currentUser): ?Utilisateur
    {
        return $this->users->firstWhere('id', '!=', $currentUser->id);
    }
}
