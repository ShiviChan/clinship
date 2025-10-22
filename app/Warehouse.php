<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function orders()
    {
        return $this->hasMany('App\Order');
    }
}
