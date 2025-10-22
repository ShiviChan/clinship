<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DeliveryPartner extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'token', 'is_active'];
}
