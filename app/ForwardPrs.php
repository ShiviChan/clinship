<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ForwardPrs extends Model
{

    protected $table = 'forward_prs';

    public $fillable = ['prs_code', 'delivery_boy', 'driver_id', 'delivery_date', 'created_by', 'created_at'];
}
