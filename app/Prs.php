<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\PickupOrder;

class Prs extends Model
{

    public $fillable = ['prs_code','delivery_boy','delivery_date', 'prs_id', 'created_by','hk_outlet_id', 'vehicle_number', 'driver_name', 'mobile', 'transporter_name', 'vehicle_type'];    
 
    protected $table = 'prs';

    public function prs_pickuporders()
    {
        return $this->hasMany('App\PickupOrder');
    }
}