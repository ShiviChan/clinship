<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ReadyToPickup extends Model
{
    protected $table = 'ready_to_pickup';
    public $fillable = ['awb', 'client', 'notified'];
}
