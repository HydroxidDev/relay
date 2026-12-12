<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    protected $fillable = ['nom', 'prenom', 'email', 'password', 'role', 'avatar'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    // "Alice Dupont"
    public function getFullNameAttribute(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    // "AD"
    public function getInitialsAttribute(): string
    {
        return strtoupper(mb_substr($this->prenom, 0, 1) . mb_substr($this->nom, 0, 1));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // --- Relationships ---

    public function conversations()
    {
        return $this->belongsToMany(
            Conversation::class, 'conversation_user', 'user_id', 'conversation_id'
        )->withPivot('rejoint_le');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'user_id');
    }

    public function sentFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'sender_id');
    }

    public function receivedFriendRequests()
    {
        return $this->hasMany(FriendRequest::class, 'receiver_id');
    }

    // Returns all accepted friends (sent or received direction)
    public function friends()
    {
        $sentIds     = FriendRequest::where('sender_id', $this->id)->where('status', 'accepted')->pluck('receiver_id');
        $receivedIds = FriendRequest::where('receiver_id', $this->id)->where('status', 'accepted')->pluck('sender_id');

        return Utilisateur::whereIn('id', $sentIds->merge($receivedIds)->unique())->get();
    }

    // Pending requests waiting for this user to respond
    public function pendingRequests()
    {
        return $this->receivedFriendRequests()->where('status', 'pending')->with('sender')->get();
    }

    // --- Bot helpers ---

    public const BOT_MESSAGE_LIMIT = 10;

    public function canUseBot(): bool
    {
        return $this->bot_messages_used < self::BOT_MESSAGE_LIMIT;
    }

    public function botMessagesRemaining(): int
    {
        return max(0, self::BOT_MESSAGE_LIMIT - $this->bot_messages_used);
    }

    public function incrementBotUsage(): void
    {
        $this->increment('bot_messages_used');
    }
}
