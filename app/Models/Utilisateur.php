<?php

namespace App\Models;

/*
 * ╔══════════════════════════════════════════════════════╗
 * ║  CLASS: Utilisateur                                  ║
 * ║  Purpose: Represents a RELAY user account.           ║
 * ║                                                      ║
 * ║  Properties:                                         ║
 * ║    nom, prenom, email, password, role, avatar        ║
 * ║                                                      ║
 * ║  Key methods:                                        ║
 * ║    full_name  → "Alice Dupont"                       ║
 * ║    initials   → "AD"                                 ║
 * ║    isAdmin()  → true if role === 'admin'             ║
 * ║                                                      ║
 * ║  Relationships:                                      ║
 * ║    belongsToMany  Conversation (via conversation_user)║
 * ║    hasMany        Message                            ║
 * ╚══════════════════════════════════════════════════════╝
 *
 * UML (simple):
 *   +------------------+
 *   |   Utilisateur    |
 *   +------------------+
 *   | -nom: string     |
 *   | -prenom: string  |
 *   | -email: string   |
 *   | -password: string|
 *   | -role: string    |
 *   +------------------+
 *   | +full_name()     |
 *   | +initials()      |
 *   | +isAdmin(): bool |
 *   | +conversations() |
 *   | +messages()      |
 *   +------------------+
 */

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Authenticatable
{
    use HasFactory, Notifiable;

    // Tell Laravel which table to use (not 'utilisateurs' by default for this class name)
    protected $table = 'utilisateurs';

    // These fields can be filled with mass assignment (e.g. Utilisateur::create([...]))
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'role',
        'avatar',
    ];

    // These fields are NEVER sent to the browser (security)
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Laravel automatically hashes the password when you set it
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    // ── Accessors ────────────────────────────────────────────

    /**
     * Returns the user's full display name.
     * Example: "Alice Dupont"
     * Usage: $user->full_name
     */
    public function getFullNameAttribute(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    /**
     * Returns the user's initials for the avatar circle.
     * Example: "AD" for Alice Dupont
     * Usage: $user->initials
     */
    public function getInitialsAttribute(): string
    {
        return strtoupper(
            mb_substr($this->prenom, 0, 1) . mb_substr($this->nom, 0, 1)
        );
    }

    // ── Methods ──────────────────────────────────────────────

    /**
     * Returns true if this user is an administrator.
     * Usage: if ($user->isAdmin()) { ... }
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // ── Relationships ─────────────────────────────────────────

    /**
     * A user participates in many conversations.
     * The pivot table is 'conversation_user'.
     */
    public function conversations()
    {
        return $this->belongsToMany(
            Conversation::class,
            'conversation_user',
            'user_id',          // FK for THIS model in pivot table
            'conversation_id'   // FK for the OTHER model in pivot table
        )->withPivot('rejoint_le');
    }

    /**
     * A user has sent many messages.
     */
    public function messages()
    {
        return $this->hasMany(Message::class, 'user_id');
    }

    // ── Friend request relationships ──────────────────────────

    /**
     * Friend requests this user SENT to others.
     * Usage: $user->sentFriendRequests
     */
    public function sentFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'sender_id');
    }

    /**
     * Friend requests other users sent TO this user.
     * Usage: $user->receivedFriendRequests
     */
    public function receivedFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'receiver_id');
    }

    /**
     * Returns all ACCEPTED friends for this user (from both directions).
     *
     * A friendship can exist in two directions in the DB:
     *   Row A: sender=me,    receiver=them → I sent the request
     *   Row B: sender=them,  receiver=me   → They sent the request
     *
     * This method merges both and returns the actual Utilisateur objects.
     */
    public function friends()
    {
        // Friends where I sent the request
        $sentIds = FriendRequest::where('sender_id', $this->id)
            ->where('status', 'accepted')
            ->pluck('receiver_id');

        // Friends where they sent the request
        $receivedIds = FriendRequest::where('receiver_id', $this->id)
            ->where('status', 'accepted')
            ->pluck('sender_id');

        $allFriendIds = $sentIds->merge($receivedIds)->unique();

        return Utilisateur::whereIn('id', $allFriendIds)->get();
    }

    /**
     * Returns the pending friend requests waiting for THIS user to respond.
     * Usage: $user->pendingRequests()  → show notification badge
     */
    public function pendingRequests()
    {
        return $this->receivedFriendRequests()
                    ->where('status', 'pending')
                    ->with('sender')
                    ->get();
    }

    // ── AI Bot helpers ────────────────────────────────────────

    /**
     * Maximum number of messages a user can send to the AI bot.
     * Change this number to adjust the limit for everyone.
     */
    public const BOT_MESSAGE_LIMIT = 10;

    /**
     * Returns true if this user can still send messages to the bot.
     * Usage: if ($user->canUseBot()) { allow chat } else { show limit message }
     */
    public function canUseBot(): bool
    {
        return $this->bot_messages_used < self::BOT_MESSAGE_LIMIT;
    }

    /**
     * How many bot messages this user has remaining.
     * Usage: "You have {{ $user->botMessagesRemaining() }} messages left with NOVA."
     */
    public function botMessagesRemaining(): int
    {
        return max(0, self::BOT_MESSAGE_LIMIT - $this->bot_messages_used);
    }

    /**
     * Increments the bot message counter by 1 and saves it.
     * Called every time the user successfully gets a reply from NOVA.
     */
    public function incrementBotUsage(): void
    {
        $this->increment('bot_messages_used');
    }
}
