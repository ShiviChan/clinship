<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CoLoader extends Model
{
    //
	public $fillable = ['name','status','created_by','hub_name'];

	public function coloaderbags()
    {
        return $this->hasMany('App\CoLoaderBag'); //faraz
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
