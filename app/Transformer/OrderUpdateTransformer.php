<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class OrderUpdateTransformer extends TransformerAbstract {
 
    public function transform($order) {
        return [
		'message' => "Data Successfully Updated",		
        'awb' => $order->awb,
        'customer_code' => $order->customer_name,
        'current_status' => $order->mapped_status,
        'remarks' => $order->remarks,
        'updated_at' => $order->updated_at,
        ];
    }
 }