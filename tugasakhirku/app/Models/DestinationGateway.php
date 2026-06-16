<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DestinationGateway extends Model
{
    use HasFactory;

    protected $fillable = [
        'destination_name',
        'latitude',
        'longitude',
        'node_code',
        'is_active',
    ];

    public function aliases()
    {
        return $this->hasMany(DestinationGatewayAlias::class, 'gateway_id');
    }
}
