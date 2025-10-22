<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CoLoaderBag extends Model
{
    //
	public $fillable = ['bag_code','co_loader_id','created_by','no_of_bags','cd_number','source','destination','weight','vol_weight','transit_mode','imgName','bagIds','in_transit','is_verified'];

	public function coloaderbags()
    {
        return $this->hasMany('App\Bag'); //faraz
    }

    public function consigments()
    {
        return $this->hasMany('App\Consignment'); //faraz
    }

    public function coloaders()
    {
        return $this->belongsTo('App\CoLoader','co_loader_id');
    }

    public function updateUntouched(array $attributes)
	{
		try {
			$timestamps = $this->timestamps;
			$this->timestamps = false;
	 
			return tap($this)->update($attributes);
		} finally {
			$this->timestamps = $timestamps;
		}
	}
}
