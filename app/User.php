<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */


    // protected $fillable = [
    //     'name', 'email', 'password', 'username', 'awb_counter','bank','account'
    // ];

    protected $guarded = [];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    public function dp_pincodes()
    {
        return $this->hasMany('App\DpPincode');
    }

    public function cod_emittances()
    {
        return $this->hasMany('App\CodRemittance');
    }

    public function user_address()
    {
        return $this->hasOne('App\UserAddress');
    }

    public function orders()
    {
        return $this->hasMany('App\Orders');
    }

    public function user_preferences()
    {
        return $this->hasMany(UserPreference::class, 'user_id', 'id');
    }

    public function updateUntouched(array $attributes)
    {
        try {
            $timestamps = $this->timestamps;
            $this->timestamps = false;

            return tap($this)->update($attributes);
        } finally {
            $this->timestamps = $timestamps;
        }
    }
}
