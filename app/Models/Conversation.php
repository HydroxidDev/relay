<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['titre', 'type'];

    public function users()
    {
        return $this->belongsToMany(
            Utilisateur::class, 'conversation_user', 'conversation_id', 'user_id'
        )->withPivot('rejoint_le');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'conversation_id')->orderBy('envoye_le');
    }

    // Most recent message — used for sidebar preview
    public function latestMessage()
    {
        return $this->hasOne(Message::class, 'conversation_id')->latestOfMany('envoye_le');
    }

    // Name to show in the sidebar / chat header
    public function getDisplayName(Utilisateur $me): string
    {
        if ($this->type === 'group') {
            return $this->titre ?? 'Group';
        }
        $other = $this->users->firstWhere('id', '!=', $me->id);
        return $other ? $other->full_name : 'Private Chat';
    }

    // The other person in a private conversation
    public function getOtherUser(Utilisateur $me): ?Utilisateur
    {
        return $this->users->firstWhere('id', '!=', $me->id);
    }
}
