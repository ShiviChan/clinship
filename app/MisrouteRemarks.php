<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class MisrouteRemarks extends Model
{
    public $fillable = ['consignment_id', 'remarks', 'created_at', 'updated_at'];

    protected $table = 'misroute_remarks';

    public function misroute_remarks()
    {
        return $this->belongsTo('App\Consignment');
    }
}