<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    //public $fillable = ['received_by', 'delivered_date_time', 'undelivered_reason', 'rto_reason', 'pcs', 'payment_mode', 're_attempt', 'pod_code', 'pod_id', 'pod_location', 'data_received_date', 'awb', 'order_id', 'customer_name', 'collectable_value', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'shipment_type', 'state', 'mobile', 'current_status', 'remarks', 'prev_status', 'prev_sub_status', 'no_of_attempts', 'last_updated_on', 'last_updated_by', 'bag_code', 'drs_code', 'bag_id', 'drs_id', 'status', 'weight', 'price', 'branch', 'position', 'caller_remarks', 'reviewed', 'caller_name', 'call_date', 'is_locked', 'delivery_partner', 'delivery_partner_awb', 'created_at', 'updated_at', 'first_attempt_date', 'rto_date', 'inscan_date', 'cod_cleared_status', 'dp_cod_remittance_id', 'inscan_by', 'pickup_location_name', 'pickup_location_contact_number', 'pickup_location_address', 'pickup_location_city', 'pickup_location_state', 'pickup_location_pincode', 'relation', 'relative_name', 'reciever_type', 'id_proof_no', 'id_proof_type', 'delivery_priority', 'cod_tracking_id', 'longitude', 'latitude', 'message_ofd_response', 'rto_awb', 'transit_to_hub', 'co_loader_bag_id', 'lwh', 'vol_weight', 'client_vol_weight', 'bag_verified_date', 'shipment_received_at_branch_date', 'pickup_location_city', 'pickup_location_pincode', 'otp', 'delivery_partner', 'delivery_partner_awb', 'rto_bag_id', 'order_id', 'length', 'width', 'height', 'manifest', 'label', 'pickup_location_state', 'length', 'width', 'height', 'warehouse_id', 'mapped_status', 'mapped_codes'];

    protected $guarded = [];

    public function order_updates()
    {
        return $this->hasMany('App\OrderUpdate');
    }

    public function warehouse()
    {
        return $this->belongsTo('App\Warehouse');
    }

    public function cod_remittances()
    {
        return $this->belongsTo('App\CodRemittance', 'cod_remittance_id');
    }

    public function users()
    {
        return $this->belongsTo('App\User', 'user_id');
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
