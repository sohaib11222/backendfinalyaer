<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceSubService extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'name',
        'price_from',
        'sort_order',
    ];

    protected $casts = [
        'price_from' => 'decimal:2',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
