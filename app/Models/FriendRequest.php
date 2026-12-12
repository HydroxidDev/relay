<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FriendRequest extends Model
{
    protected $fillable = ['sender_id', 'receiver_id', 'status'];

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isAccepted(): bool { return $this->status === 'accepted'; }

    public function sender()   { return $this->belongsTo(Utilisateur::class, 'sender_id'); }
    public function receiver() { return $this->belongsTo(Utilisateur::class, 'receiver_id'); }
}
