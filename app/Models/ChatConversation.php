<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_user_id',
        'provider_user_id',
        'last_message_at',
        'last_message_preview',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_user_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('buyer_user_id', $userId)->orWhere('provider_user_id', $userId);
    }

    public function otherParticipantFor(User $user): ?User
    {
        if ($user->id === $this->buyer_user_id) {
            return $this->provider;
        }

        if ($user->id === $this->provider_user_id) {
            return $this->buyer;
        }

        return null;
    }
}
