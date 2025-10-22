<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RtoBag extends Model
{
    public $fillable = ['bag_code', 'seal_number', 'awbs', 'hub', 'is_verified', 'is_transited', 'item_count', 'co_loader_name', 'cd_slip_image', 'cd_number', 'trans_type', 'created_by', 'created_at', 'updated_at'];

    public function rtobags()
    {
        return $this->hasMany('App\Consignment');
    }
}
