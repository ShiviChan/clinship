<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PickupOrderDetails extends Model
{

    public $fillable = ['po_number', 'item_count', 'bag_count', 'created_at','updated_at'];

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
