<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderUpdate extends Model
{
    //public $fillable = ['order_id','last_updated_by','location','current_status','remarks','created_at','updated_at'];   

    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo('App\Order');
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
