<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'contenu',
        'type',
        'envoye_le',
        'user_id',
        'conversation_id',
        'media_path',
        'media_type',
    ];

    protected function casts(): array
    {
        return ['envoye_le' => 'datetime'];
    }

    // Is this a GIF message?
    public function isGif(): bool
    {
        return $this->type === 'gif';
    }

    // Is this an uploaded image or video?
    public function isMedia(): bool
    {
        return $this->type === 'media';
    }

    // Is this a bot reply (user_id is NULL)?
    public function isBot(): bool
    {
        return $this->user_id === null;
    }

    // Public URL for uploaded media files
    public function mediaUrl(): ?string
    {
        return $this->media_path ? asset('storage/' . $this->media_path) : null;
    }

    // The user who sent this message (null for bot messages)
    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'user_id');
    }

    // The conversation this message belongs to
    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }
}
