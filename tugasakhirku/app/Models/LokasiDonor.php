<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LokasiDonor extends Model
{
    use HasFactory;
    protected $table = 'lokasi_donor';

    protected $fillable = [
        'nama',
        'alamat',
        'latitude',
        'longitude',
    ];
}
