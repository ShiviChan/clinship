<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class ConsignmentUpdateTransformer extends TransformerAbstract {
 
    public function transform($consignment) {
        return [
		'message' => "Data Successfully Updated",		
        'awb' => $consignment->awb,
        'customer_code' => $consignment->customer_name,
        'current_status' => $consignment->current_status,
        'remarks' => $consignment->remarks,
        'updated_at' => $consignment->updated_at,
        ];
    }
 }