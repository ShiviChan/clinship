<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ConsignmentUpdate extends Model
{
    //
   public $fillable = ['pod_code','consignment_id','last_updated_on','last_updated_by','location','current_status','remarks','bag_code','drs_code','created_at','updated_at'];    
   
   public function consignment()
    {
        return $this->belongsTo('App\Consignment');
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
