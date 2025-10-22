<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    //
	public $fillable = ['employee_id','status','remarks'];
	
	public function employees()
    {
        return $this->belongsTo('App\Employee');
    }

}


