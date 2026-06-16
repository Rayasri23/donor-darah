<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadNode extends Model
{
    protected $fillable = [
        'node_code',
        'latitude',
        'longitude',
        'label'
    ];
}
