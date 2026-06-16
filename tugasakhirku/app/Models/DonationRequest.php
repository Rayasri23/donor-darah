<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DonationRequest extends Model
{
    protected $fillable = [
        'requester_id',
        'donor_id',
        'message',
        'location',
        'requester_lat',
        'requester_lng',
        'donor_lat',
        'donor_lng',
        'status',
        'completed_at'
    ];

    public function requester() { return $this->belongsTo(User::class, 'requester_id'); }
    public function donor() { return $this->belongsTo(User::class, 'donor_id'); }
}
