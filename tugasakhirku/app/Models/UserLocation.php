<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserLocation extends Model
{
    protected $fillable = ['user_id','label','latitude','longitude','is_primary','is_donor'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
