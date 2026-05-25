<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderVerificationDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_profile_id',
        'file_path',
        'original_name',
        'mime_type',
        'size',
    ];

    public function providerProfile()
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
