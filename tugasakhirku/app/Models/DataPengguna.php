<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataPengguna extends Model
{
    use HasFactory;
    protected $table = 'data_pengguna';
    
    protected $fillable = [
    'user_id',  
    'nama',
    'email',
    'jenis_kelamin',
    'golongan_darah',
    'tempat_lahir',
    'tanggal_lahir',
    'alamat',
    'kelurahan',
    'kecamatan',
    'kota_kab',
    'provinsi',
    'telepon'
];

 protected $casts = [
        'tanggal_lahir' => 'date',
    ];
public function user()
{
    return $this->belongsTo(User::class, 'user_id', 'id');
}

}