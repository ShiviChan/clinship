<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BranchPincodeTat extends Model
{
    protected $table = "pincode_tats";
    public $fillable = ['pincode', 'del_tat', 'mum_tat', 'bang_tat', 'kol_tat'];
    public $timestamps = false;
}
