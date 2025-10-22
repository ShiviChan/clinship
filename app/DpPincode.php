<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DpPincode extends Model
{
    public $fillable = ['user_id','pincode','state','city','branch']; 
	public $timestamps = false;

	public function users()
    {
        return $this->belongsTo('App\User');
    }
}
