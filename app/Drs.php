<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Drs extends Model
{
    //
   public $fillable = ['drs_code','delivery_boy','delivery_date', 'drs_id'];    

   protected $table = 'drs';

    public function drs_consignments()
    {
        return $this->hasMany('App\Consignment');
    }

    public function cod_cash(){

        return $this->hasMany('App\Consignment')->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'like', 'COD')->where('cod_payment_mode','like','Cash')->selectRaw('sum(collectable_value)');
        
    }

    public function cod_digital(){

        return $this->hasMany('App\Consignment')->where('current_status', \Config::get('constants.deliveryStatus1'))->select(['id', 'drs_id', 'current_status']);
        
    }

    

}
