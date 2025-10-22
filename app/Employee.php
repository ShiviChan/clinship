<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    //
	public $fillable = ['name','emp_id','branch','mobile','user_type','designation','enable'];
	
	public function attendances()
    {
        return $this->hasMany('App\Attendance');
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

