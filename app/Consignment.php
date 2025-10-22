<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Consignment extends Model
{
    //
    public $fillable = ['received_by', 'delivered_date_time', 'undelivered_reason', 'rto_reason', 'pcs', 'payment_mode', 're_attempt', 'pod_code', 'pod_id', 'pod_location', 'data_received_date', 'awb', 'order_id', 'customer_name', 'collectable_value', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'shipment_type', 'state', 'mobile', 'current_status', 'remarks', 'prev_status', 'prev_sub_status', 'no_of_attempts', 'last_updated_on', 'last_updated_by', 'bag_code', 'drs_code', 'bag_id', 'drs_id', 'status', 'weight', 'price', 'branch', 'position', 'caller_remarks', 'reviewed', 'caller_name', 'call_date', 'is_locked', 'delivery_partner', 'delivery_partner_awb', 'created_at', 'updated_at', 'first_attempt_date', 'rto_date', 'inscan_date', 'cod_cleared_status', 'dp_cod_remittance_id', 'inscan_by', 'pickup_location_name', 'pickup_location_contact_number', 'pickup_location_address', 'updated_by_platform', 'packet_updation_location', 'battery_power', 'relation', 'relative_name', 'reciever_type', 'id_proof_no', 'id_proof_type', 'delivery_priority', 'cod_tracking_id', 'longitude', 'latitude', 'message_ofd_response', 'rto_awb', 'transit_to_hub', 'co_loader_bag_id', 'lwh', 'vol_weight', 'client_vol_weight', 'bag_verified_date', 'shipment_received_at_branch_date', 'pickup_location_city', 'pickup_location_pincode', 'otp', 'delivery_partner', 'delivery_partner_awb', 'rto_bag_id'];



    /**
     * Get the consignment updates for the consignment.
     */
    public function consignment_updates()
    {
        return $this->hasMany('App\ConsignmentUpdate');
    }

    /**
     * Get the bag that this consignment belongs to.
     */
    public function bag()
    {
        return $this->belongsTo('App\Bag');
    }

    public function drs()
    {
        return $this->belongsTo('App\Drs');
    }

    public function misroute_remarks()
    {
        return $this->hasMany('App\MisrouteRemarks');
    }

    public function ndr_client_updates()
    {
        return $this->hasMany('App\NdrClientUpdate');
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
        // delete all related photos 
        $this->consignment_updates()->forceDelete();
        // as suggested by Dirk in comment,
        // it's an uglier alternative, but faster
        // Photo::where("user_id", $this->id)->delete()

        // delete the user
        return parent::forceDelete();
    }

    public function coloaderbags()
    {
        return $this->belongsTo('App\CoLoaderBag');
    }

    public function rtobags()
    {
        return $this->belongsTo('App\RtoBag', 'rto_bag_id');
    }
}
