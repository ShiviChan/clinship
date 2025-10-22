<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    public $fillable = ['branch', 'scanned', 'missing', 'extra'];

    protected $table = 'audit';
}
