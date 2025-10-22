<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LastScan extends Model
{
    public $fillable = ['awb', 'branch', 'last_updated_by', 'created_at', 'updated_at'];
}
