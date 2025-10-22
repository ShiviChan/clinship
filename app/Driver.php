<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Driver extends Model
{

	public $fillable = ['driver_name', 'branch', 'vehicle_number', 'mobile', 'password', 'status', 'is_hub', 'created_by'];

	public function riderattendances()
	{
		return $this->hasMany('App\RiderAttendance', 'delivery_boy_id');
	}

	public static function getRiderMobile($id)
	{
		return	Driver::select('mobile','driver_name')->where('id', $id)->get();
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
