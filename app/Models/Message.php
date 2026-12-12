<?php

namespace App\Models;

/*
 * ╔══════════════════════════════════════════════════════╗
 * ║  CLASS: Message                                      ║
 * ║  Purpose: Represents one message in a conversation.  ║
 * ║                                                      ║
 * ║  Properties:                                         ║
 * ║    contenu      → text of the message, or a GIF URL  ║
 * ║    type         → 'text' or 'gif'                    ║
 * ║    envoye_le    → timestamp when it was sent         ║
 * ║    user_id      → FK to the sender                   ║
 * ║    conversation_id → FK to the conversation          ║
 * ║                                                      ║
 * ║  Key methods:                                        ║
 * ║    isGif()  → true if this message is a GIF          ║
 * ║                                                      ║
 * ║  Relationships:                                      ║
 * ║    belongsTo  Utilisateur  (the sender)              ║
 * ║    belongsTo  Conversation (the thread)              ║
 * ╚══════════════════════════════════════════════════════╝
 */

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'contenu',
        'type',
        'envoye_le',
        'user_id',
        'conversation_id',
        'media_path',
        'media_type',
    ];

    // Tell Laravel that 'envoye_le' is a date, so we can call ->format() on it
    protected function casts(): array
    {
        return [
            'envoye_le' => 'datetime',
        ];
    }

    // ── Methods ──────────────────────────────────────────────

    /**
     * Returns true if this message contains a GIF (not plain text).
     * Usage: if ($message->isGif()) { render <img> instead of text }
     */
    public function isGif(): bool
    {
        return $this->type === 'gif';
    }

    /**
     * Returns true if this message has an uploaded image or video.
     * Usage: if ($message->isMedia()) { render <img> or <video> tag }
     */
    public function isMedia(): bool
    {
        return $this->type === 'media';
    }

    /**
     * Returns the full public URL for the uploaded media file.
     * Uses Laravel's storage helper so it works in all environments.
     * Usage: <img src="{{ $message->mediaUrl() }}">
     */
    public function mediaUrl(): ?string
    {
        if (!$this->media_path) return null;
        return asset('storage/' . $this->media_path);
    }

    // ── Relationships ─────────────────────────────────────────

    /**
     * The user who sent this message.
     * Usage: $message->utilisateur->full_name
     */
    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'user_id');
    }

    /**
     * The conversation this message belongs to.
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }
}
