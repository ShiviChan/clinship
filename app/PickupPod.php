<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PickupPod extends Model
{
    //
   public $fillable = ['pod_code','delivery_boy','delivery_date', 'created_by','route_no', 'vehicle_number', 'driver_name', 'mobile', 'transporter_name', 'vehicle_type', 'facility_name'];    

   protected $table = 'pickup_pod';

    public function pickup_pod_consignments()
    {
        return $this->hasMany('App\PickupOrder');
    }


    public function orders()
    {
        return $this->hasMany('App\PickupOrder','pod_id','id');
    }

}
