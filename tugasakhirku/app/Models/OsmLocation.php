<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OsmLocation extends Model
{
    protected $table = 'osm_locations';

    protected $fillable = [
        'name',
        'category',
        'amenity',
        'latitude',
        'longitude',
        'address',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}
