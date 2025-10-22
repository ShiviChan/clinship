<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NdrClientUpdate extends Model
{
    public $fillable = ['consignment_id','client_name','fake_remarks_by','branch','drs_code','created_at','updated_at'];    
   
   public function consignment()
    {
        return $this->belongsTo('App\Consignment');
    }
}
