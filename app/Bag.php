<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Bag extends Model
{
    //
   public $fillable = ['bag_code','seal_number','to_branch','in_transit','co_loader_bag_id', 'is_verified', 'created_by','transit_to_hub'];    

    public function bag_consignments()
    {
        return $this->hasMany('App\Consignment'); //faraz
    }

    public function coloader_bags()
    {
        return $this->belongsTo('App\CoLoaderBag');
    }

}
