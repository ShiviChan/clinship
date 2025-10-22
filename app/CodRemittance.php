<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CodRemittance extends Model
{
    protected $guarded = [];

    public function cod_remittances_orders()
    {
        return $this->hasMany('App\Order');
    }

    public function user()
    {
        return $this->belongsTo('App\User');
    }
}
