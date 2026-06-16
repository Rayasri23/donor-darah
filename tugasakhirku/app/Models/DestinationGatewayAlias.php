<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DestinationGatewayAlias extends Model
{
    use HasFactory;

    protected $fillable = [
        'gateway_id',
        'alias_name',
        'is_active',
    ];

    public function gateway()
    {
        return $this->belongsTo(DestinationGateway::class, 'gateway_id');
    }
}
