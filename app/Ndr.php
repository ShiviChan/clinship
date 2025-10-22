<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Ndr extends Model
{
    protected $table = 'ndrs';

    protected $fillable = [
        'awb',
        'order_no',
        'ndr_instruction',
        'remarks',
        'customer_name',
        'mobile',
        'address',
        'next_attempt_date',
        'customers_Interaction',
        'delivery_attempts',
        'pickup_date',
        'ndr_recevied_at',
        'created_at',
        'updated_at'
    ];
}
