<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RiderAttendance extends Model
{
    protected $table = 'rider_attendence';
    protected $fillable = array('delivery_boy_id', 'status', 'location', 'lat', 'lng');
    
    public function riders()
    {
        return $this->belongsTo('App\Driver');
    }
}
