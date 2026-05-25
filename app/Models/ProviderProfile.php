<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'store_name',
        'store_email',
        'store_phone',
        'store_location',
        'referral_code',
        'avatar_path',
        'banner_path',
        'verification_status',
        'verification_requested_at',
        'verification_reviewed_at',
        'verification_review_notes',
        'categories',
        'social_links',
    ];

    protected $casts = [
        'categories' => 'array',
        'social_links' => 'array',
        'verification_requested_at' => 'datetime',
        'verification_reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verificationDocuments()
    {
        return $this->hasMany(ProviderVerificationDocument::class);
    }
}
