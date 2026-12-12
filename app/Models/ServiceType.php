<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceType extends Model
{
    protected $table = 'service_types';

    protected $fillable = [
        'code',
        'name_ar',
        'category',
        'origin_type',
        'track_type',
        'description_ar',
        'is_active',
        'is_upgrade_only',
        'requires_payment',
        'fee_amount',
        'sort_order',
    ];

    protected $casts = [
        'is_active'        => 'boolean',
        'is_upgrade_only'  => 'boolean',
        'requires_payment' => 'boolean',
    ];
}
