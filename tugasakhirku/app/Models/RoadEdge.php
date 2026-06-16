<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadEdge extends Model
{
    protected $fillable = [
        'from_node_code',
        'to_node_code',
        'length_m',
        'one_way',
        'weight',
        'label',
        'geometry',
    ];
}
