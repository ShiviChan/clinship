<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PickupOrderUpdate extends Model
{
    //
   public $fillable = ['prs_code','pickup_order_id','last_updated_on','last_updated_by','location','current_status','remarks','drs_code','created_at','updated_at'];    
   
   public function PickupOrder()
    {
        return $this->belongsTo('App\PickupOrder');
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

	public function createUntouched(array $attributes)
    {
        try {
            $timestamps = $this->timestamps;
            //$this->timestamps = false;
     
            return tap($this)->create($attributes);
        } finally {
            $this->timestamps = $timestamps;
        }
    }


}
