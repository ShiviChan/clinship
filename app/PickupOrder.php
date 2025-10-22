<?php
namespace App;

use Illuminate\Database\Eloquent\Model;

class PickupOrder extends Model
{
    //
   public $fillable = ['id','awb','order_id','pickup_date','pickup_delivered_date','client_name','client_contact_number','client_pincode','client_address','seller_name','seller_contact_number','seller_pincode','seller_address','recieved_count','manifest_count','bag_count','manifest_image_url','bag_image_url','pickup_image','check_list','pickup_time','pickup_type','prs_id','prs_code','branch','current_status','remarks','prev_status','last_updated_by','pod_id','pod_code','last_updated_on','position','pickup_quantity','created_at','updated_at'];  
   
   

    /**
     * Get the PickupOrder updates for the PickupOrder.
     */
    public function PickupOrder_updates()
    {
        return $this->hasMany('App\PickupOrderUpdate');
    }


	public function scopeWithoutTimestamps()
    {
        $this->timestamps = false;
        return $this;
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

    
	
	public function forceDelete()
    {
        $this->PickupOrder_updates()->forceDelete();
        return parent::forceDelete();
    }

    public function coloaderbags()
    {
        return $this->belongsTo('App\CoLoaderBag');
    }	
}