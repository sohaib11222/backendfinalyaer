<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_user_id',
        'service_category_id',
        'name',
        'slug',
        'short_description',
        'full_description',
        'price_from',
        'price_to',
        'discount_price',
        'video_path',
        'is_active',
    ];

    protected $casts = [
        'price_from' => 'decimal:2',
        'price_to' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_user_id');
    }

    public function media()
    {
        return $this->hasMany(ServiceMedia::class);
    }

    public function subServices()
    {
        return $this->hasMany(ServiceSubService::class);
    }

    public function availabilitySlots()
    {
        return $this->hasMany(ServiceAvailabilitySlot::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
