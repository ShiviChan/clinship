<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Riders extends Model
{

	protected $table = 'riders';

	protected $fillable = [
		'name',
		'email',
		'password',
		'mobile'
	];

	protected $hidden = [
		'password',
		'remember_token',
	];
	public static function getRiderMobile($id)
	{
		return	Riders::select('mobile', 'name')->where('id', $id)->get();
	}

	protected $casts = [
		'email_verified_at' => 'datetime',
	];
}
