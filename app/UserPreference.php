<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    protected $fillable = ['user_id', 'section', 'is_visible'];

    public function users()
        {
            return $this->belongsTo('App\User', 'user_id');
        }
}
